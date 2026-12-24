<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/** The POST actions of pages/nusignups.php: settings (globeadmin), decisions and invitations (admin right 'signup'). */
final class NuSignupsPage
{
	/** @return array{0: array, 1: array<string, string>} [settings shown, errors] */
	public static function post(array $s, bool $isGa): array
	{
		if (!nu_is_post()) return [$s, []];
		$action = (string)nu_post('action');
		$back = static fn(string $tab): string => nu_url('signups', ['tab' => $tab]);
		if ($action === 'save') {
			if (!$isGa) nu_redirect($back('requests'));
			NuSecurity::requireRecentAuth(nu_url('signups', ['tab' => 'settings']));
			$doms = is_array($_POST['rule_domain'] ?? null) ? array_values($_POST['rule_domain']) : [];
			$accs = is_array($_POST['rule_access'] ?? null) ? array_values($_POST['rule_access']) : [];
			$rules = [];
			$errors = [];
			foreach ($doms as $i => $d) {
				$d = is_string($d) ? trim($d) : '';
				if ($d === '') continue;
				if (NuSignup::domain($d) === '') $errors['rules'] = t('su_err_domain_format', $d);
				$rules[] = ['domain' => $d, 'access' => is_string($accs[$i] ?? null) ? $accs[$i] : ''];
			}
			$fields = is_array($_POST['fields'] ?? null) ? array_filter($_POST['fields'], 'is_string') : [];
			$new = NuSignup::clean(['on' => nu_check('on') === '1', 'who' => nu_post('who'), 'default_access' => nu_post('default_access'), 'rules' => $rules, 'approval' => nu_check('approval') === '1',
				'mail_to' => nu_post('mail_to'), 'expire_days' => nu_post('expire_days'), 'fields' => array_values(array_intersect($fields, array_map('strval', array_keys(NuSignup::fields(false)))))]);
			$errors += NuSignup::errors($new);
			if ($errors) {
				nu_flash('danger', t('err_check_form'));
				return [$new, $errors];
			}
			if ($new !== $s) {
				nu_setting_json_save(NuSignup::KEY, $new, NuAuth::actor(''));
				NuLog::write('signup_settings', 'zzzzsys_nunext_setting', NuSignup::KEY, NuLog::diff(array_map(static fn($x) => is_array($x) ? (string)json_encode($x) : (string)(is_bool($x) ? (int)$x : $x), $s),
					array_map(static fn($x) => is_array($x) ? (string)json_encode($x) : (string)(is_bool($x) ? (int)$x : $x), $new)));
			}
			nu_flash('success', $new !== $s ? t('su_saved') : t('set_saved_none'));
			nu_redirect($back('settings'));
		}
		if (!NuSignup::canDecide()) nu_redirect($back('requests'));
		if ($action === 'approve' || $action === 'reject') {
			$err = NuSignup::decide((string)nu_post('id'), $action === 'approve');
			nu_flash($err === '' ? 'success' : 'danger', $err === '' ? t($action === 'approve' ? 'su_approved' : 'su_rejected') : $err);
			nu_redirect($back('requests'));
		}
		if ($action === 'invite') {
			NuSecurity::requireRecentAuth($back('invites'));
			try {
				$_SESSION[NuSess::SIGNUP_LINK] = NuSignup::invite((string)nu_post('label'), (string)nu_post('access'), (int)nu_post('days'), (int)nu_post('uses'));
			} catch (RuntimeException $e) {
				nu_flash('danger', $e->getMessage());
			}
			nu_redirect($back('invites'));
		}
		if ($action === 'invite_delete') {
			NuSignup::deleteInvitation((string)nu_post('id'));
			nu_flash('success', t('su_inv_deleted'));
			nu_redirect($back('invites'));
		}
		nu_redirect($back('requests'));
	}
}
