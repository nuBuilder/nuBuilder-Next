<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * Test e-mails (core/numailredirect.php) – form posts of the dialog in the user menu, back to the page they came from:
 *   on / off   e-mails of this session to the test address, or to the real recipients (not in the mode "every e-mail")
 *   own        the own test address of the signed-in user ('' = the default: the shared address / the user's e-mail address)
 * For the globeadmin and users whose admin role has the right "Test e-mails" – also while they act as another user.
 */

$back = NuAuth::validNext(nu_post('back')) ?? nu_url('home');
if (!nu_is_post()) nu_redirect($back);
if (!NuMailRedirect::mine()) { http_response_code(403); nu_fatal(t('err_forbidden'), t('err_forbidden_hint'), true); }

switch (nu_post('action')) {
	case 'on':
	case 'off':
		if (NuMailRedirect::mode() === 'all') break;
		$on = nu_post('action') === 'on';
		NuMailRedirect::setSession($on);
		NuLog::write($on ? 'mail_redirect_on' : 'mail_redirect_off', 'zzzzsys_user', (string)(NuMailRedirect::actor()['id'] ?? ''), []);
		$to = NuMailRedirect::addressOf((array)NuMailRedirect::actor());
		nu_flash($on && $to === '' ? 'warning' : 'success', $on ? ($to !== '' ? t('mredir_flash_on', $to) : t('mredir_err_no_address')) : t('mredir_flash_off'));
		break;
	case 'own':
		$err = NuMailRedirect::saveOwn(nu_post('to'));
		nu_flash($err === null ? 'success' : 'danger', $err ?? t('mredir_saved'));
		break;
}
nu_redirect($back);
