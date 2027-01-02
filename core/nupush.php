<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * Notifications on phones and computers while nuBuilder Next is closed (Web Push): RFC 8030 (delivery), RFC 8291 (encryption, aes128gcm)
 * and RFC 8292 (VAPID, who sends) – written with PHP's openssl, no library.
 *   setting 'push'  {on, title, pub, priv} – switched on under Notifications → Manage → Settings; pub / priv = the VAPID key pair of this
 *                   installation (priv sealed with $nuConfigSecretKey); title false = the lock screen shows a neutral text only
 *   table           zzzzsys_nunext_push: one row per device (pk = sha256 of the address the browser's push service gave)
 *   sending         when a notification appears: after the page has answered (shutdown), scheduled ones by nucron.php or with the next
 *                   check of anybody's bell; once per notification (sent_push_at, compare and swap)
 *   client          assets/js/nunotifyset.js (this device: sound, push), the service worker of core/nupwa.php shows the message
 * The push services of Google, Mozilla, Apple and Microsoft carry the message encrypted; only their addresses are accepted.
 */
final class NuPush
{
	public const T = 'zzzzsys_nunext_push';
	public const SETTING = 'push';
	public const COOKIE = 'nunext_push';        // this device: id of its row – signing out ends the messages here
	private const MAX_DEVICES = 10;             // per user
	private const PARALLEL = 20;
	private const SPKI = '3059301306072a8648ce3d020106082a8648ce3d030107034200';   // ASN.1 before a P-256 public key

	/** Tests: fn(string $endpoint, list<string> $headers, string $body): int (HTTP code) instead of the network. @var callable|null */
	public static $transport = null;
	private static bool $shutdown = false;
	/** Texts of messages, language + key => text: many devices, few languages. @var array<string, string> */
	private static array $texts = [];

	// ================================================================= settings

	/** @return array{on: bool, title: bool, pub: string, priv: string} */
	public static function settings(): array
	{
		try { $d = nu_setting_json(self::SETTING); } catch (Throwable $ig) { nu_ignored($ig, 'push settings'); $d = []; }
		return ['on' => !empty($d['on']), 'title' => !empty($d['title']), 'pub' => (string)($d['pub'] ?? ''), 'priv' => (string)($d['priv'] ?? '')];
	}

	/** What this server lacks: '' or a text. */
	public static function missing(): string
	{
		if (!function_exists('openssl_pkey_derive') || !function_exists('curl_multi_init')) return t('push_no_ext');
		return NuPwa::enabled() ? '' : t('push_no_pwa');
	}

	public static function on(): bool
	{
		$s = self::settings();
		return $s['on'] && $s['pub'] !== '' && self::missing() === '';
	}

	/** Switches it on or off. The key pair is made once: a new one makes every subscription worthless. */
	public static function save(bool $on, bool $title): void
	{
		$s = self::settings();
		if ($on && ($s['pub'] === '' || self::privateKey($s) === null)) {
			[$s['pub'], $priv] = self::newKeys();
			$s['priv'] = NuSecret::seal($priv, 'push|');
			if (nu_db()->tableExists(self::T)) nu_db()->run('DELETE FROM ' . self::T);
		}
		if ($on && !$s['on']) {
			nu_db()->run('UPDATE ' . NuNotify::T . ' SET sent_push_at = ? WHERE sent_push_at IS NULL AND status = \'published\' AND (publish_at IS NULL OR publish_at <= ?)',
				[date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]);                  // what is out already is not announced again
		}
		nu_setting_json_save(self::SETTING, ['on' => $on, 'title' => $title, 'pub' => $s['pub'], 'priv' => $s['priv']]);
	}

	/** PEM of the private key, null when it cannot be read (another $nuConfigSecretKey). */
	private static function privateKey(array $s): ?string
	{
		$pem = $s['priv'] === '' ? null : NuSecret::tryOpen($s['priv'], 'push|');
		return $pem !== null && str_contains($pem, 'PRIVATE KEY') ? $pem : null;
	}

	/** A test copy of this database must not reach the phones of real users (App cloner). */
	public static function markCopy(NuDB $target): int
	{
		if (!$target->tableExists('zzzzsys_nunext_setting')) return 0;
		$n = $target->tableExists(self::T) ? (int)$target->value('SELECT COUNT(*) FROM ' . self::T) : 0;
		if ($target->tableExists(self::T)) $target->run('DELETE FROM ' . self::T);
		$target->run("DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = ?", [self::SETTING]);
		return $n;
	}

	// ================================================================= devices

	/** Only the push services of the browser makers (no other address is ever called). In developer mode also a test server on this computer. */
	public static function validEndpoint(string $url): bool
	{
		if (strlen($url) > 1000) return false;
		if (nu_cfg('nuConfigDevMode') && preg_match('~^http://127\.0\.0\.1:\d{2,5}/push-test/[\w-]+$~', $url)) return true;
		$p = parse_url($url);
		if (!is_array($p) || ($p['scheme'] ?? '') !== 'https' || isset($p['user']) || isset($p['pass']) || (isset($p['port']) && $p['port'] !== 443)) return false;
		return (bool)preg_match('~^(fcm\.googleapis\.com|jmt17\.google\.com|([a-z0-9-]+\.)*push\.services\.mozilla\.com|([a-z0-9-]+\.)*push\.apple\.com|([a-z0-9-]+\.)*notify\.windows\.com)$~',
			strtolower((string)($p['host'] ?? '')));
	}

	/** Stores this device for the signed-in user. @return string '' or what is wrong */
	public static function subscribe(array $in): string
	{
		$u = NuAuth::user();
		if (!$u || !self::on() || NuDemo::active() || NuImpersonate::active()) return t('push_not_now');
		$url = (string)($in['endpoint'] ?? '');
		$pub = (string)($in['p256dh'] ?? ''); $auth = (string)($in['auth'] ?? '');
		$raw = NuSso::b64urlDecode($pub);
		if (!self::validEndpoint($url) || strlen($raw) !== 65 || $raw[0] !== "\x04" || strlen(NuSso::b64urlDecode($auth)) !== 16) return t('push_bad_device');
		NuSchema::ensure();
		$db = nu_db();
		$id = hash('sha256', $url);
		$row = ['user_id' => (string)$u['id'], 'endpoint' => $url, 'p256dh' => $pub, 'auth' => $auth, 'scope' => ($in['scope'] ?? '') === 'all' ? 'all' : 'important',
			'lang' => nu_lang_choice(), 'device' => mb_substr(NuSessions::agent((string)($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 100)];
		$old = $db->one('SELECT user_id FROM ' . self::T . ' WHERE ' . self::T . '_id = ?', [$id]);
		if ($old) $db->update(self::T, $row, self::T . '_id', $id);
		else $db->insert(self::T, [self::T . '_id' => $id, 'created_at' => date('Y-m-d H:i:s')] + $row);
		if (!$old || (string)$old['user_id'] !== (string)$u['id']) {
			NuLog::write('push_device_added', self::T, substr($id, 0, 25), ['device' => $row['device']]);
			$ids = array_column($db->all('SELECT ' . self::T . '_id AS i FROM ' . self::T . ' WHERE user_id = ? ORDER BY created_at DESC', [(string)$u['id']]), 'i');
			foreach (array_slice($ids, self::MAX_DEVICES) as $x) if ($x !== $id) $db->delete(self::T, self::T . '_id', (string)$x);
		}
		self::cookie($id);
		return '';
	}

	/** Removes a device of the signed-in user ('' = this one). */
	public static function unsubscribe(string $id): bool
	{
		$u = NuAuth::user();
		$here = self::here();
		if ($id === '') $id = $here;
		if (!$u || $id === '' || !nu_db()->tableExists(self::T)) return false;
		$n = nu_db()->run('DELETE FROM ' . self::T . ' WHERE ' . self::T . '_id = ? AND user_id = ?', [$id, (string)$u['id']])->rowCount();
		if ($id === $here) self::cookie('');
		if ($n) NuLog::write('push_device_removed', self::T, substr($id, 0, 25));
		return $n > 0;
	}

	/** Signing out on this device: no more messages here until the user signs in again (the page then registers the device again). */
	public static function signedOut(): void
	{
		if (self::here() === '') return;
		try { self::unsubscribe(''); } catch (Throwable $ig) { nu_ignored($ig, 'push at sign-out'); }
	}

	/** Id of this device's row as the cookie says, '' = none. */
	public static function here(): string
	{
		$v = $_COOKIE[self::COOKIE] ?? '';
		return is_string($v) && preg_match('/^[a-f0-9]{64}$/', $v) ? $v : '';
	}

	private static function cookie(string $id): void
	{
		if (headers_sent()) return;
		setcookie(self::COOKIE, $id, ['expires' => $id === '' ? 1 : time() + 400 * 86400, 'path' => NuSecurity::cookiePath(), 'secure' => nu_https(), 'httponly' => true, 'samesite' => 'Lax']);
	}

	/** Devices of a user: id, device, scope, created_at, last_at, here. @return list<array<string, mixed>> */
	public static function devices(string $userId): array
	{
		if (!nu_db()->tableExists(self::T)) return [];
		$here = self::here();
		return array_map(static fn(array $r): array => ['id' => (string)$r['i'], 'device' => (string)$r['device'], 'scope' => (string)$r['scope'],
			'added' => date(nu_dfmt('d.m.Y'), (int)strtotime((string)$r['created_at'])), 'here' => (string)$r['i'] === $here],
			nu_db()->all('SELECT ' . self::T . '_id AS i, device, scope, created_at FROM ' . self::T . ' WHERE user_id = ? ORDER BY created_at DESC', [$userId]));
	}

	public static function removeAll(string $userId): int
	{
		return nu_db()->tableExists(self::T) ? nu_db()->run('DELETE FROM ' . self::T . ' WHERE user_id = ?', [$userId])->rowCount() : 0;
	}

	/** Housekeeping: devices of deleted users. */
	public static function purgeOrphans(): int
	{
		$db = nu_db();
		if (!$db->tableExists(self::T)) return 0;
		$n = 0;
		foreach (array_column($db->all('SELECT DISTINCT user_id FROM ' . self::T . " WHERE user_id <> 'globeadmin'"), 'user_id') as $id) {
			if (!$db->value('SELECT COUNT(*) FROM zzzzsys_user WHERE zzzzsys_user_id = ?', [$id])) $n += self::removeAll((string)$id);
		}
		return $n;
	}

	// ================================================================= sending notifications

	/** Something may be due: looked at after the page has answered, so nobody waits for the push services. */
	public static function later(): void
	{
		if (self::$shutdown || !self::on() || NuDemo::active()) return;
		self::$shutdown = true;
		register_shutdown_function(static function (): void {
			try {
				if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
				if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
				nu_ignore_abort();
				nu_time_limit(120);
				self::sendDue();
			} catch (Throwable $e) {
				error_log('nuBuilder Next push: ' . $e->getMessage());
			}
		});
	}

	/** Notifications that have appeared and were not pushed yet (not older than a day: nobody wants yesterday's at once). @return int messages accepted */
	public static function sendDue(): int
	{
		if (!self::on() || !NuNotify::ready()) return 0;
		$db = nu_db();
		$now = date('Y-m-d H:i:s');
		$n = 0;
		foreach ($db->all('SELECT zzzzsys_nunext_notification_id AS id FROM ' . NuNotify::T . " WHERE status = 'published' AND sent_push_at IS NULL"
			. ' AND (publish_at IS NULL OR publish_at <= ?) AND (expires_at IS NULL OR expires_at > ?) AND COALESCE(publish_at, updated_at, created_at) > ?',
			[$now, $now, date('Y-m-d H:i:s', time() - 86400)]) as $r) $n += self::send((string)$r['id']);
		return $n;
	}

	/** One notification to the devices of its recipients who have not read it. @return int accepted by the push services */
	public static function send(string $id): int
	{
		$n = NuNotify::load($id);
		$db = nu_db();
		if (!$n || $db->run('UPDATE ' . NuNotify::T . ' SET sent_push_at = ? WHERE zzzzsys_nunext_notification_id = ? AND sent_push_at IS NULL',
			[date('Y-m-d H:i:s'), $id])->rowCount() !== 1) return 0;
		$devs = $db->all('SELECT * FROM ' . self::T);
		if (!$devs) return 0;
		$to = array_flip(array_column(array_filter(NuNotify::receipts($n)['rows'], static fn(array $r): bool => $r['read_at'] === ''), 'user'));
		$active = NuNotify::people();                                          // a fixed list may name users who left since
		$important = self::important($n);
		$devs = array_values(array_filter($devs, static fn(array $d): bool => isset($to[(string)$d['user_id']]) && ($important || $d['scope'] === 'all')
			&& ($d['user_id'] === 'globeadmin' || isset($active[(string)$d['user_id']]))));
		if (!$devs) return 0;
		$ttl = (string)$n['expires_at'] !== '' ? max(60, min(86400, (int)strtotime((string)$n['expires_at']) - time())) : 86400;
		$r = self::deliver($devs, static fn(array $d): array => self::message((string)$d['lang'], $id, (string)$n['title'],
			NuNotify::bodyText((string)$n['body'], (string)($n['format'] ?? ''))), $ttl, $important, $id);
		NuLog::write('notification_pushed', NuNotify::T, $id, $r);
		return $r['sent'];
	}

	/** "Important ones only": level Warning or Important, or it must be confirmed. */
	public static function important(array $n): bool
	{
		return in_array((string)$n['level'], ['warning', 'danger'], true) || (string)$n['must_confirm'] === '1';
	}

	/** What the device shows. The lock screen can be read by anyone nearby: title and text only when the setting allows it. @return array<string, string> */
	private static function message(string $lang, string $id, string $title, string $text): array
	{
		$show = self::settings()['title'];
		return ['t' => $show ? mb_substr($title, 0, 120) : NuPwa::name(), 'b' => $show ? mb_strimwidth(trim((string)preg_replace('/\s+/u', ' ', $text)), 0, 240, '…') : self::text($lang, 'push_neutral'),
			'id' => $id, 'u' => $id === '' ? 'index.php?p=notifications' : 'index.php?p=notifications#n' . rawurlencode($id)];
	}

	/** A text in the language of the device's user (the sender may use another one). */
	private static function text(string $lang, string $key): string
	{
		$l = strtolower(substr($lang, 0, 2));
		if (!isset(NU_LANGS[$l])) $l = 'en';
		return self::$texts[$l . $key] ??= (string)((require NU_ROOT . '/lang/' . $l . '.php')[$key] ?? t($key));
	}

	/** A test message to this device. @return string '' or what went wrong */
	public static function test(): string
	{
		$u = NuAuth::user();
		$d = $u && nu_db()->tableExists(self::T) ? nu_db()->one('SELECT * FROM ' . self::T . ' WHERE ' . self::T . '_id = ? AND user_id = ?', [self::here(), (string)$u['id']]) : null;
		if (!$d || !self::on()) return t('push_not_now');
		$r = self::deliver([$d], static fn(array $x): array => ['t' => NuPwa::name(), 'b' => self::text((string)$x['lang'], 'push_test_text'), 'id' => 'test', 'u' => 'index.php?p=notifications'], 60, true, 'test');
		return $r['sent'] ? '' : t($r['gone'] ? 'push_gone' : 'push_failed', $r['error'] ?? '?');
	}

	/**
	 * Encrypts and posts one message per device, several at a time; devices the push service no longer knows are deleted, a busy
	 * service (429, 5xx, no answer) is asked once more. @return array{sent: int, gone: int, failed: int, error?: string}
	 */
	private static function deliver(array $devs, callable $message, int $ttl, bool $urgent, string $topic): array
	{
		$out = ['sent' => 0, 'gone' => 0, 'failed' => 0];
		$s = self::settings();
		$pem = self::privateKey($s);
		if ($pem === null) return ['failed' => count($devs), 'error' => 'key'] + $out;
		$db = nu_db();
		$jwt = [];
		$todo = [];
		foreach ($devs as $d) {
			if (!self::validEndpoint((string)$d['endpoint'])) { $out['failed']++; continue; }
			$p = (array)parse_url((string)$d['endpoint']);
			$aud = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
			$jwt[$aud] ??= self::vapid($aud, $pem);
			try {
				$body = self::encrypt((string)json_encode($message($d), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE), (string)$d['p256dh'], (string)$d['auth']);
			} catch (Throwable $e) { $out['failed']++; $out['error'] = $e->getMessage(); continue; }
			$todo[] = [(string)$d[self::T . '_id'], (string)$d['endpoint'], ['Content-Type: application/octet-stream', 'Content-Encoding: aes128gcm', 'TTL: ' . $ttl,
				'Urgency: ' . ($urgent ? 'high' : 'normal'), 'Topic: ' . substr((string)preg_replace('/[^A-Za-z0-9_-]/', '', $topic), 0, 32),
				'Authorization: vapid t=' . $jwt[$aud] . ', k=' . $s['pub']], $body];
		}
		for ($try = 0; $try < 2 && $todo; $try++) {
			if ($try) sleep(2);
			$again = [];
			foreach (array_chunk($todo, self::PARALLEL) as $chunk) {
				foreach (self::post($chunk) as $i => [$code, $err]) {
					[$id] = $chunk[$i];
					if ($code >= 200 && $code < 300) { $out['sent']++; continue; }
					if ($code === 404 || $code === 410) { $out['gone']++; $db->delete(self::T, self::T . '_id', $id); continue; }   // unsubscribed in the browser
					$out['error'] = $code ? 'HTTP ' . $code : $err;
					if (!$try && ($code === 0 || $code === 429 || $code >= 500)) $again[] = $chunk[$i]; else $out['failed']++;
				}
			}
			$todo = $again;
		}
		return $out;
	}

	/** @param list<array{0: string, 1: string, 2: list<string>, 3: string}> $chunk @return list<array{0: int, 1: string}> HTTP code, error */
	private static function post(array $chunk): array
	{
		if (is_callable(self::$transport)) return array_map(static fn(array $c): array => [(int)(self::$transport)($c[1], $c[2], $c[3]), ''], $chunk);
		$mh = curl_multi_init();
		$hs = [];
		foreach ($chunk as $c) {
			$h = curl_init($c[1]);
			curl_setopt_array($h, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $c[3], CURLOPT_HTTPHEADER => $c[2], CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 5,
				CURLOPT_TIMEOUT => 10, CURLOPT_RETURNTRANSFER => true]);
			curl_multi_add_handle($mh, $h);
			$hs[] = $h;
		}
		do { $st = curl_multi_exec($mh, $run); if ($run) curl_multi_select($mh, 0.5); } while ($run && $st === CURLM_OK);
		$out = [];
		foreach ($hs as $h) { $out[] = [(int)curl_getinfo($h, CURLINFO_HTTP_CODE), curl_error($h)]; curl_multi_remove_handle($mh, $h); }
		return $out;
	}

	// ================================================================= cryptography

	/** A P-256 key pair. @return array{0: string, 1: string} [public key base64url (65 bytes), private key PEM] */
	public static function newKeys(): array
	{
		$k = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
		if ($k === false || !openssl_pkey_export($k, $pem)) throw new RuntimeException('openssl: ' . (openssl_error_string() ?: 'no EC key'));
		return [NuSso::b64url(self::point($k)), (string)$pem];
	}

	private static function point(OpenSSLAsymmetricKey $k): string
	{
		$d = (array)openssl_pkey_get_details($k);
		return "\x04" . str_pad((string)$d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad((string)$d['ec']['y'], 32, "\0", STR_PAD_LEFT);
	}

	/** RFC 8291: the body for one device. $pem and $salt only for the test with the example of the RFC. */
	public static function encrypt(string $text, string $p256dh, string $auth, ?string $pem = null, ?string $salt = null): string
	{
		$ua = NuSso::b64urlDecode($p256dh);
		$peer = openssl_pkey_get_public("-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin(self::SPKI) . $ua), 64, "\n") . "-----END PUBLIC KEY-----\n");
		$own = openssl_pkey_get_private($pem ?? self::newKeys()[1]);
		if ($peer === false || $own === false) throw new RuntimeException('bad key');
		$secret = openssl_pkey_derive($peer, $own, 32);
		if ($secret === false) throw new RuntimeException('no shared secret');
		$as = self::point($own);
		$salt ??= random_bytes(16);
		$mac = static fn(string $key, string $data): string => hash_hmac('sha256', $data, $key, true);
		$ikm = $mac($mac(NuSso::b64urlDecode($auth), $secret), "WebPush: info\0" . $ua . $as . "\x01");
		$prk = $mac($salt, $ikm);
		$cek = substr($mac($prk, "Content-Encoding: aes128gcm\0\x01"), 0, 16);
		$nonce = substr($mac($prk, "Content-Encoding: nonce\0\x01"), 0, 12);
		$tag = '';
		$c = openssl_encrypt($text . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);
		if ($c === false) throw new RuntimeException('encryption failed');
		return $salt . pack('N', 4096) . chr(65) . $as . $c . $tag;
	}

	/** RFC 8292: the signed statement who sends (12 hours). */
	private static function vapid(string $aud, string $pem): string
	{
		$base = NuSecurity::mailBaseUrl();
		$mail = (string)(NuMail::settings()['from'] ?? '');
		$sub = filter_var($mail, FILTER_VALIDATE_EMAIL) ? 'mailto:' . $mail : (str_starts_with($base, 'https://') ? $base : 'mailto:noreply@nubuilder.com');
		$in = NuSso::b64url('{"typ":"JWT","alg":"ES256"}') . '.' . NuSso::b64url((string)json_encode(['aud' => $aud, 'exp' => time() + 43200, 'sub' => $sub], JSON_UNESCAPED_SLASHES));
		if (!openssl_sign($in, $der, $pem, OPENSSL_ALGO_SHA256)) throw new RuntimeException('signature failed');
		return $in . '.' . NuSso::b64url(self::rawSignature($der));
	}

	/** ECDSA signature: ASN.1 (openssl) → r and s with 32 bytes each (JWT). */
	public static function rawSignature(string $der): string
	{
		$out = '';
		$p = 2 + (ord($der[1]) & 0x80 ? ord($der[1]) & 0x7f : 0);
		for ($i = 0; $i < 2; $i++) {
			$len = ord($der[$p + 1]);
			$out .= str_pad(ltrim(substr($der, $p + 2, $len), "\0"), 32, "\0", STR_PAD_LEFT);
			$p += 2 + $len;
		}
		return $out;
	}
}
