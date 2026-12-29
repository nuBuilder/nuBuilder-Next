<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/** Functions of the page pages/nunotifyapi.php (code review R7: a page defines no global function). */
final class NuNotifyApiPage
{
	public static function out(array $d, int $status = 200): never
	{
		nu_json($d, $status);
	}

	/** What the dialogue "Sound and phone" needs: texts, whether push is on, the key, the user's devices. */
	public static function device(): array
	{
		$u = NuAuth::user();
		$tx = [];
		foreach (['title', 'hint', 'sound', 'sound_tip', 'off', 'important', 'all', 'important_tip', 'try', 'here', 'here_tip', 'send_test', 'test_sent', 'devices', 'this', 'added',
			'no_https', 'ios', 'denied', 'unsupported', 'is_off', 'to_settings', 'not_now', 'failed', 'blocked'] as $k) $tx[$k] = t('push_' . $k);
		$tx += ['close' => t('close'), 'remove' => t('remove')];
		$may = $u['globeadmin'] || NuAdmin::can('notifications', 'change');
		return ['ok' => true, 'texts' => $tx, 'on' => NuPush::on(), 'key' => NuPush::settings()['pub'], 'why' => NuPush::missing(),
			'may' => !NuDemo::active() && !NuImpersonate::active(), 'settings' => $may ? nu_url('notifications', ['tab' => 'manage', 'settings' => '1']) : '', 'devices' => NuPush::devices((string)$u['id'])];
	}

	/** The POST actions of pages/nunotifyapi.php – $nuIn: the page's variables before them; returned: what the page shows afterwards. */
	public static function post(array $nuIn): array
	{
		if (nu_is_post()) {
			$in = json_decode((string)file_get_contents('php://input'), true);
			$in = is_array($in) ? $in : [];
			$a = nu_scalar($in['action'] ?? '');
			if ($a === 'act') {                                  // a button of the notification (procedure of form code)
				$r = NuNotify::act(nu_scalar($in['id'] ?? ''), (int)($in['i'] ?? -1), nu_scalar($in['comment'] ?? ''));
				if (!$r['ok']) NuNotifyApiPage::out(['ok' => false, 'error' => $r['error']] + NuNotify::summary(), 422);
				NuNotifyApiPage::out(['ok' => true, 'message' => $r['message']] + NuNotify::summary());
			}
			if ($a === 'push_on' || $a === 'push_off' || $a === 'push_test') {       // this device (assets/js/nunotifyset.js)
				$e = '';
				if ($a === 'push_off') NuPush::unsubscribe(nu_scalar($in['id'] ?? ''));
				else $e = $a === 'push_on' ? NuPush::subscribe($in) : NuPush::test();
				NuNotifyApiPage::out($e === '' ? self::device() : ['ok' => false, 'error' => $e], $e === '' ? 200 : 422);
			}
			if ($a === 'readall') NuNotify::readAll();
			elseif (!NuNotify::setState(nu_scalar($in['id'] ?? ''), $a)) NuNotifyApiPage::out(['ok' => false, 'error' => t('err_not_found')], 404);
		}
		return [];
	}
}
