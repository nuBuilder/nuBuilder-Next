<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/** The POST actions of pages/nusignup.php (registration for visitors) – the page renders the result. */
final class NuSignupPage
{
	/** First step: name, e-mail, custom fields. */
	public static function ask(?array $invite): array
	{
		$v = ['name' => '', 'email' => '', 'uf' => []];
		$errors = [];
		$sent = false;
		if (nu_is_post()) {
			[$v, $errors] = NuSignup::check($_POST, $invite);
			if (!$errors) {
				// a field people do not see, and a form sent faster than anybody types: a program – it gets the usual answer, nothing happens
				$bot = nu_post('website') !== '' || time() - (int)($_SESSION[NuSess::SIGNUP] ?? time()) < 2;
				if (!$bot && NuSignup::limited()) $errors['form'] = t('su_err_limit');
				else {
					NuLog::write('signup_form', '', '', $bot ? ['refused' => 'bot'] : [], ['id' => '', 'login' => mb_substr($v['email'], 0, 50)]);
					if (!$bot) NuSignup::request($v, $invite);
					$sent = true;
				}
			}
		}
		if (!$sent && !isset($_SESSION[NuSess::SIGNUP])) $_SESSION[NuSess::SIGNUP] = time();
		return [$v, $errors, $sent];
	}

	/** Second step (link of the e-mail): the password. @return array{0: array<string, string>, 1: ?array} [errors, result] */
	public static function password(array $r): array
	{
		$errors = [];
		if (!nu_is_post()) return [$errors, null];
		$new = (string)($_POST['new'] ?? '');
		$min = NuPwPolicy::minLength();
		if (mb_strlen($new) < $min) $errors['new'] = t('pw_err_min', $min);
		elseif (strlen($new) > 72) $errors['new'] = t('err_too_long', 72);
		if ($new !== (string)($_POST['confirm'] ?? '')) $errors['confirm'] = t('pw_err_confirm');
		if (!$errors && ($p = NuAuth::passwordPolicy($new, '', ['login' => (string)$r['email'], 'email' => (string)$r['email'], 'name' => (string)$r['name']])) !== null) $errors['new'] = $p;
		if ($errors) return [$errors, null];
		try {
			return [[], NuSignup::confirm($r, $new)];
		} catch (Throwable $e) {
			if (!$e instanceof RuntimeException) error_log('nuBuilder Next registration: ' . $e->getMessage());
			return [['form' => $e instanceof RuntimeException ? $e->getMessage() : t('err_unexpected')], null];
		}
	}
}
