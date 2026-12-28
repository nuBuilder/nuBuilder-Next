<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/** The POST actions of pages/nuexternalapps.php. */
final class NuExternalappsPage
{
	/** $nuIn: the page's variables before them; returned: what the page shows afterwards. */
	public static function post(array $nuIn): array
	{
		$errors = $nuIn['errors'] ?? []; $s = $nuIn['s']; $form = $nuIn['form'] ?? null; $u = $nuIn['u'];
		if (!nu_is_post()) return compact('errors', 's', 'form');
		NuSecurity::requireRecentAuth(nu_url('externalapps'));
		if (nu_post('action') === 'end') {
			$n = NuExternalApps::endAll();
			NuLog::write('external_apps_ended', 'zzzzsys_nunext_setting', NuExternalApps::KEY, ['sessions' => $n]);
			nu_flash('success', t('xapp_ended', $n));
			nu_redirect(nu_url('externalapps'));
		}
		if (nu_post('action') !== 'save') return compact('errors', 's', 'form');
		[$paths, $bad] = NuExternalApps::parse((string)($_POST['paths'] ?? ''));
		$on = nu_check('on') === '1';
		if ($bad) $errors['paths'] = implode(' ', array_map(static fn($l, $k) => t($k, (string)$l), array_keys($bad), $bad));
		elseif ($on && !$paths) $errors['paths'] = t('xapp_err_empty');
		$name = trim((string)nu_post('name')) ?: 'PHPSESSID';
		if (!NuExternalApps::validName($name)) $errors['name'] = t('xapp_err_name');
		if ($errors) {
			$form = $_POST;
			nu_flash('danger', t('err_check_form'));
			return compact('errors', 's', 'form');
		}
		$saved = NuExternalApps::save(['on' => $on, 'paths' => $paths, 'name' => $name, 'hours' => (int)nu_post('hours')], (string)$u['login']);
		if ($saved !== $s) {
			if (!$saved['on']) NuExternalApps::endAll();
			NuLog::write('external_apps_changed', 'zzzzsys_nunext_setting', NuExternalApps::KEY, ['on' => $saved['on'] ? 1 : 0,
				'paths' => implode(' ', $saved['paths']), 'name' => $saved['name'], 'hours' => $saved['hours']]);
		}
		nu_flash('success', $saved !== $s ? t('xapp_saved') : t('set_saved_none'));
		nu_redirect(nu_url('externalapps'));
	}
}
