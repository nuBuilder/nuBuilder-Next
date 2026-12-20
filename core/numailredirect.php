<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * E-mails to a test address instead of the real recipients (the owner: 1C, 2B, 3, 4A, 5A, 6A, 7).
 *
 * Who: the real user of the request – the globeadmin, also while acting as a user or testing an admin role, and users whose admin
 * role has the right "Test e-mails" (mailtest), also while they act as a user. Each has an address: an own one (set in the user
 * menu, setting mail_redirect_users {user id: address}), else the globeadmin the shared test address (mail_redirect_to) and an admin
 * his own e-mail address.
 *
 * Global switch (E-mail → Settings, setting mail_redirect_mode):
 *   ''       off – the people above can still switch it on for their session (user menu)
 *   'admins' on for them – each can switch it off for his session
 *   'all'    every e-mail of the installation goes to the test address, also those of users, the scheduler, webhooks and the API
 *            (test copies – the App cloner sets it in a new copy); the session switch and "Never" of a form do not apply
 * Per form (design mode, sfo_json nunext.mail_redirect): 'always' (for the people above, whatever the session switch says),
 * 'never' (real recipients – e.g. a newsletter form), else the switch decides. E-mails of a procedure count for the form it was
 * started from (FORM_ID of the hash).
 * Never redirected: the sign-in e-mails (two-factor code, forgot password, login link – tags of NuMail::send()).
 * A redirected e-mail: To = the test address, no Cc / Bcc, subject "[Test] …", a box with the original recipients at the top of
 * the body; attachments and Reply-To stay. E-mail log: state "redirected", the original recipients in eml_json.redirect. When a
 * redirect is due but there is no address, the e-mail is not sent (error) – never to the real recipients by mistake.
 */
final class NuMailRedirect
{
	public const MODE   = 'mail_redirect_mode';
	public const TO     = 'mail_redirect_to';
	public const USERS  = 'mail_redirect_users';
	public const MODES  = ['', 'admins', 'all'];
	public const RIGHT  = 'mailtest';
	public const EXEMPT = ['nunext_2fa', 'nunext_reset', 'nunext_login_token'];
	public const PREFIX = '[Test] ';

	/** Tag of the e-mail being sent (NuMail::send() sets it around nuEmail()). */
	public static string $tag = '';

	/** The redirect of the last NuMailer::send(): ['to' => test address, 'orig' => ['to' => …, 'cc' => …, 'bcc' => …]] – read by NuMailer::log(). */
	public static ?array $last = null;

	public static function mode(): string
	{
		$m = (string)(nu_setting_value(self::MODE) ?? '');
		return in_array($m, self::MODES, true) ? $m : '';
	}

	public static function globalTo(): string
	{
		return trim((string)(nu_setting_value(self::TO) ?? ''));
	}

	/** The real user of the request {id, login, globeadmin} – the one acting as another user, not the user acted as; null without a user. */
	public static function actor(): ?array
	{
		$u = NuAuth::user();
		if (!$u || !empty($u['demo'])) return null;
		$imp = NuImpersonate::active();
		if ($imp && is_array($imp['orig'] ?? null)) {
			$o = $imp['orig'];
			return ['id' => (string)($o['id'] ?? ''), 'login' => (string)($o['login'] ?? ''), 'globeadmin' => !empty($o['globeadmin'])];
		}
		return ['id' => (string)$u['id'], 'login' => (string)$u['login'], 'globeadmin' => !empty($u['globeadmin'])];
	}

	/** May this user use test e-mails: the globeadmin, or his admin role has the right "Test e-mails". */
	public static function eligible(?array $a): bool
	{
		if (!$a || $a['id'] === '') return false;
		if ($a['globeadmin']) return true;
		$r = NuAdmin::roleOfUser($a['id']);
		return $r !== null && (string)($r['rights'][self::RIGHT] ?? '') !== '';
	}

	/** May the signed-in user (the real one) use the switch in the user menu. */
	public static function mine(): bool
	{
		return self::eligible(self::actor());
	}

	/** @return array<string, string> own addresses by user id */
	public static function users(): array
	{
		$j = json_decode((string)(nu_setting_value(self::USERS) ?? ''), true);
		return is_array($j) ? array_map('strval', array_filter($j, 'is_string')) : [];
	}

	/** The own address set in the user menu ('' = none). */
	public static function ownSet(array $a): string
	{
		return trim(self::users()[$a['id']] ?? '');
	}

	/** The address this user's e-mails go to: his own one, else the globeadmin the shared test address, an admin his e-mail address. */
	public static function addressOf(array $a): string
	{
		$own = self::ownSet($a);
		if ($own !== '') return $own;
		if ($a['globeadmin']) return self::globalTo();
		$mail = trim((string)nu_db()->value('SELECT sus_email FROM zzzzsys_user WHERE zzzzsys_user_id = ?', [$a['id']]));
		return $mail !== '' ? $mail : self::globalTo();
	}

	/** The switch of this session: true / false, null = not touched (the global switch decides). */
	public static function sessionChoice(): ?bool
	{
		$v = $_SESSION[NuSess::MAIL_REDIRECT] ?? null;
		return is_bool($v) ? $v : null;
	}

	/** Are the signed-in user's e-mails redirected right now (without a form setting) – the badge and the user menu show it. */
	public static function on(): bool
	{
		$m = self::mode();
		if ($m === 'all') return true;
		return self::mine() && (self::sessionChoice() ?? $m === 'admins');
	}

	public static function setSession(bool $on): void
	{
		$_SESSION[NuSess::MAIL_REDIRECT] = $on;
	}

	/** The form's setting: '' (follow the switch), 'always', 'never'. */
	public static function formSetting(?string $formId): string
	{
		if ($formId === null || $formId === '') return '';
		$m = NuFormMeta::load($formId);
		$v = $m ? (string)(NuFormMeta::nunextJson(isset($m->form['sfo_json']) ? (string)$m->form['sfo_json'] : null)['mail_redirect'] ?? '') : '';
		return in_array($v, ['always', 'never'], true) ? $v : '';
	}

	/**
	 * Where an e-mail sent now goes: null = to its real recipients, a string = to this test address ('' = a redirect is due but no
	 * address is set: the e-mail is not sent).
	 */
	public static function target(?string $formId = null): ?string
	{
		if (in_array(self::$tag, self::EXEMPT, true)) return null;
		$m = self::mode();
		$a = self::actor();
		if ($m === 'all') return $a && self::eligible($a) ? self::addressOf($a) : self::globalTo();
		if (!self::eligible($a)) return null;
		$formId ??= class_exists('NuPhp', false) ? (string)(NuPhp::$hash['FORM_ID'] ?? '') : '';
		$f = self::formSetting($formId);
		if ($f === 'never') return null;
		if ($f === 'always' || (self::sessionChoice() ?? $m === 'admins')) return self::addressOf($a);
		return null;
	}

	/**
	 * Applies the redirect to an e-mail of NuMailer::send(): replaces the recipients, marks subject and body. Returns an error text when
	 * the e-mail must not be sent (no test address), null otherwise. $lists: NuMailer's [[address, name], …] by kind.
	 */
	public static function apply(array &$lists, string &$subject, string &$body, bool $html): ?string
	{
		self::$last = null;
		$to = self::target();
		if ($to === null) return null;
		$list = array_values(array_filter(NuMailer::addressList($to), static fn($x) => NuMailer::validAddress($x[0])));
		if (!$list) return t('mredir_err_no_address');
		$orig = [];
		foreach (['to', 'cc', 'bcc'] as $k) $orig[$k] = array_map(static fn($x) => $x[1] !== '' ? $x[1] . ' <' . $x[0] . '>' : $x[0], $lists[$k]);
		$lists['to'] = $list;
		$lists['cc'] = $lists['bcc'] = [];
		if (!str_starts_with($subject, self::PREFIX)) $subject = self::PREFIX . $subject;
		$body = self::box($orig, $html) . $body;
		self::$last = ['to' => implode(', ', array_column($list, 0)), 'orig' => $orig];
		return null;
	}

	/** The box with the original recipients at the top of the body. */
	public static function box(array $orig, bool $html): string
	{
		$rows = [];
		foreach (['to' => 'To', 'cc' => 'Cc', 'bcc' => 'Bcc'] as $k => $label) if ($orig[$k]) $rows[$label] = implode(', ', $orig[$k]);
		if (!$html) {
			$t = '--- ' . t('mredir_box_title') . " ---\n";
			foreach ($rows as $l => $v) $t .= $l . ': ' . $v . "\n";
			return $t . "---\n\n";
		}
		$h = '<div style="font:13px/1.4 system-ui,-apple-system,Segoe UI,sans-serif;background:#fff3cd;color:#664d03;border:1px solid #ffe69c;border-radius:6px;padding:10px 12px;margin:0 0 16px">'
			. '<div style="font-weight:600;margin-bottom:4px">' . h(t('mredir_box_title')) . '</div>';
		foreach ($rows as $l => $v) $h .= '<div><span style="display:inline-block;min-width:36px;font-weight:600">' . $l . ':</span> ' . h($v) . '</div>';
		return $h . '</div>';
	}

	/** NuMailer::log(): the row of a redirected e-mail – state "redirected", the address it went to, the original recipients in eml_json. */
	public static function logRow(array &$row): void
	{
		$r = self::$last;
		self::$last = null;
		if ($r === null) return;
		if ($row['eml_state'] === 'sent') $row['eml_state'] = 'redirected';
		$row['eml_to'] = $r['to'];
		$row['eml_cc'] = $row['eml_bcc'] = '';
		if (!str_starts_with((string)$row['eml_subject'], self::PREFIX)) $row['eml_subject'] = self::PREFIX . $row['eml_subject'];
		$j = is_string($row['eml_json'] ?? null) ? json_decode($row['eml_json'], true) : null;
		$j = is_array($j) ? $j : ($row['eml_json'] !== null && $row['eml_json'] !== '' ? ['json' => $row['eml_json']] : []);
		$j['redirect'] = $r['orig'];
		$row['eml_json'] = json_encode($j, JSON_UNESCAPED_UNICODE);
	}

	/** Saves the global switch (E-mail → Settings). @return array<string, string> errors by field */
	public static function save(string $mode, string $to): array
	{
		$to = trim($to);
		$errors = [];
		if (!in_array($mode, self::MODES, true)) $errors['mail_redirect_mode'] = t('err_invalid');
		foreach (NuMailer::addressList($to) as [$addr]) if (!NuMailer::validAddress($addr)) $errors['mail_redirect_to'] = t('user_err_email');
		if (mb_strlen($to) > 500) $errors['mail_redirect_to'] = t('err_too_long', 500);
		if ($mode === 'all' && $to === '') $errors['mail_redirect_to'] = t('mredir_err_all_needs_to');
		if ($errors) return $errors;
		$was = [self::mode(), self::globalTo()];
		$stamp = ['updated_at' => date('Y-m-d H:i:s'), 'updated_by' => (string)(NuAuth::currentRaw()['login'] ?? '')];
		nu_setting_save(self::MODE, ['setting_value' => $mode] + $stamp);
		nu_setting_save(self::TO, ['setting_value' => $to] + $stamp);
		if ($was !== [$mode, $to]) NuLog::write('mail_redirect', 'zzzzsys_nunext_setting', self::MODE, ['mode' => $mode, 'to' => $to]);
		return [];
	}

	/** Saves the own address of the signed-in (real) user from the user menu; '' removes it. Returns an error text or null. */
	public static function saveOwn(string $to): ?string
	{
		$a = self::actor();
		if (!self::eligible($a)) return t('err_forbidden');
		$to = trim($to);
		foreach (NuMailer::addressList($to) as [$addr]) if (!NuMailer::validAddress($addr)) return t('user_err_email');
		if (mb_strlen($to) > 500) return t('err_too_long', 500);
		$all = self::users();
		if ($to === '') unset($all[$a['id']]); else $all[$a['id']] = $to;
		nu_setting_save(self::USERS, ['setting_value' => json_encode($all, JSON_UNESCAPED_UNICODE), 'updated_at' => date('Y-m-d H:i:s'), 'updated_by' => $a['login']]);
		return null;
	}

	/** In a database copied by the App cloner: every e-mail goes to the test address (mode "all"), with this installation's address. */
	public static function markCopy(NuDB $target): void
	{
		$stamp = ['updated_at' => date('Y-m-d H:i:s'), 'updated_by' => 'appcloner'];
		nu_setting_save(self::MODE, ['setting_value' => 'all'] + $stamp, $target);
		if (self::globalTo() !== '') nu_setting_save(self::TO, ['setting_value' => self::globalTo()] + $stamp, $target);
	}

	// ----------------------------------------------------------------- top bar and user menu (core/nulayout.php)

	/** The badge in the top bar while the signed-in user's e-mails go to a test address – opens the dialog. */
	public static function badge(): string
	{
		if (!self::on()) return '';
		$a = self::actor();
		$to = self::mode() === 'all' && !self::eligible($a) ? self::globalTo() : ($a ? self::addressOf($a) : '');
		$tip = $to !== '' ? t('mredir_badge_tip', $to) : t('mredir_err_no_address');
		$tag = self::mine() ? 'button' : 'span';   // users in the mode "every e-mail": a label only
		$attr = $tag === 'button' ? ' type="button" data-bs-toggle="modal" data-bs-target="#nuMailRedirDlg"' : '';
		return '<' . $tag . ' class="badge nuMailRedirBadge' . ($to === '' ? ' nuMailRedirNone' : '') . '" id="nuMailRedirBadge" title="' . h($tip) . '" aria-label="' . h($tip) . '"' . $attr . '>'
			. '<i class="bi bi-envelope-arrow-up me-1"></i><span class="d-none d-lg-inline">' . h(t('mredir_badge')) . '</span></' . $tag . '>';
	}

	/** The entry of the user menu (opens the dialog). */
	public static function menuItem(): string
	{
		if (!self::mine()) return '';
		return '<li><button type="button" class="dropdown-item d-flex align-items-center" id="nuMenuMailRedir" data-bs-toggle="modal" data-bs-target="#nuMailRedirDlg">'
			. '<i class="bi bi-envelope-arrow-up me-2"></i><span class="me-auto">' . h(t('mredir_menu')) . '</span>'
			. '<span class="badge ms-2 ' . (self::on() ? 'text-bg-warning">' . h(t('mredir_on')) : 'text-bg-secondary">' . h(t('mredir_off'))) . '</span></button></li>';
	}

	/** The dialog: switch for this session and the own address. */
	public static function dialog(): string
	{
		if (!self::mine()) return '';
		$a = (array)self::actor();
		$m = self::mode();
		$on = self::on();
		$back = 'index.php?' . (string)($_SERVER['QUERY_STRING'] ?? '');
		$def = $a['globeadmin'] ? self::globalTo() : trim((string)nu_db()->value('SELECT sus_email FROM zzzzsys_user WHERE zzzzsys_user_id = ?', [$a['id']]));
		$csrf = nu_csrf_field();
		$hidden = $csrf . '<input type="hidden" name="back" value="' . h($back) . '">';
		$state = $m === 'all' ? t('mredir_state_all') : ($m === 'admins' ? t('mredir_state_admins') : t('mredir_state_off'));
		$h = '<div class="modal fade" id="nuMailRedirDlg" tabindex="-1" aria-labelledby="nuMailRedirTitle" aria-hidden="true"><div class="modal-dialog"><div class="modal-content">'
			. '<div class="modal-header"><h2 class="modal-title h6" id="nuMailRedirTitle"><i class="bi bi-envelope-arrow-up me-2"></i>' . h(t('mredir_title')) . '</h2>'
			. '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="' . h(t('close')) . '"></button></div>'
			. '<div class="modal-body"><p class="small text-body-secondary">' . h(t('mredir_intro')) . '</p>'
			. '<p class="small mb-3"><span class="text-body-secondary">' . h(t('mredir_global')) . ':</span> ' . h($state) . '</p>';
		if ($m === 'all') {
			$h .= '<div class="alert alert-warning small mb-3">' . h(t('mredir_all_hint')) . '</div>';
		} else {
			$h .= '<form method="post" action="' . h(nu_url('mailtest')) . '" class="d-flex align-items-center gap-2 mb-3">' . $hidden
				. '<input type="hidden" name="action" value="' . ($on ? 'off' : 'on') . '">'
				. '<span class="me-auto">' . h(t($on ? 'mredir_now_on' : 'mredir_now_off')) . '</span>'
				. '<button type="submit" class="btn btn-sm ' . ($on ? 'btn-outline-secondary' : 'btn-warning') . '" id="nuMailRedirToggle">' . h(t($on ? 'mredir_switch_off' : 'mredir_switch_on')) . '</button></form>';
		}
		$h .= '<form method="post" action="' . h(nu_url('mailtest')) . '">' . $hidden . '<input type="hidden" name="action" value="own">'
			. '<label class="form-label small" for="nuMailRedirOwn">' . h(t('mredir_own')) . '</label>'
			. '<div class="input-group input-group-sm"><input type="text" class="form-control" id="nuMailRedirOwn" name="to" maxlength="500" autocomplete="email"'
			. ' value="' . h(self::ownSet($a)) . '" placeholder="' . h($def !== '' ? $def : t('mredir_own_ph')) . '">'
			. '<button type="submit" class="btn btn-outline-primary">' . h(t('save')) . '</button></div>'
			. '<div class="form-text">' . h(t($a['globeadmin'] ? 'mredir_own_hint_ga' : 'mredir_own_hint')) . '</div></form>'
			. '</div></div></div></div>';
		return $h;
	}
}
