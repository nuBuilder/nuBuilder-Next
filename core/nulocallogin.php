<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * Sign-in button for the globeadmin on a developer's own computer: $nuConfigLocalLogin = true in nuconfig.php (the file only, never a
 * setting of the database) replaces the globeadmin's password – not a second factor, IP access or the log.
 *
 * It works only while browser and server are the same computer. The request must come from a loopback address AND name localhost /
 * 127.0.0.1 as its host (a foreign domain that points to 127.0.0.1 is refused) AND show no sign of a proxy or tunnel. A proxy on the same
 * computer that hides every trace cannot be told apart – so the variable belongs on development computers only, and the Security check
 * is red as soon as the installation is opened in another way.
 */
final class NuLocalLogin
{
	private const HOSTS = ['localhost', '127.0.0.1', '[::1]'];

	/** Headers a proxy, load balancer or tunnel adds. */
	private const PROXY = ['HTTP_FORWARDED', 'HTTP_VIA', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'HTTP_TRUE_CLIENT_IP', 'HTTP_X_CLIENT_IP', 'HTTP_X_ORIGINAL_HOST', 'HTTP_X_ORIGINAL_FOR', 'HTTP_CDN_LOOP'];

	public static function enabled(): bool
	{
		return (nu_config()['nuConfigLocalLogin'] ?? false) === true;
	}

	/** The button is shown and works for this request. */
	public static function ready(): bool
	{
		return self::enabled() && (string)nu_cfg('nuConfigDBGlobeadminUsername') !== '' && !NuDemo::configured()
			&& self::isLocal($_SERVER, (bool)nu_cfg('nuConfigTrustProxy'), (string)nu_cfg('nuConfigBaseURL'));
	}

	/** Is this request from a browser on the server's own computer? $s = $_SERVER (given by the unit tests). */
	public static function isLocal(array $s, bool $trustProxy = false, string $baseUrl = ''): bool
	{
		if ($trustProxy || !self::loopback((string)($s['REMOTE_ADDR'] ?? ''))) return false;
		if (($s['SERVER_ADDR'] ?? '') !== '' && !self::loopback((string)$s['SERVER_ADDR'])) return false;
		if (!self::localHost((string)($s['HTTP_HOST'] ?? ''))) return false;
		if ($baseUrl !== '' && !self::localUrl($baseUrl)) return false;                    // the installation has a public address
		if (($s['SERVER_PROTOCOL'] ?? '') === 'HTTP/1.0') return false;                    // no browser – nginx speaks it to the server behind it
		foreach ($s as $k => $v) {
			if (in_array($k, self::PROXY, true) || str_starts_with((string)$k, 'HTTP_X_FORWARDED') || str_starts_with((string)$k, 'HTTP_CF_')) return false;
		}
		foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $k) {                                  // the address the browser itself shows
			if (($s[$k] ?? '') !== '' && !self::localUrl((string)$s[$k])) return false;
		}
		return !in_array($s['HTTP_SEC_FETCH_SITE'] ?? '', ['cross-site', 'same-site'], true) || ($s['REQUEST_METHOD'] ?? 'GET') === 'GET';
	}

	private static function loopback(string $ip): bool
	{
		if (str_starts_with(strtolower($ip), '::ffff:')) $ip = substr($ip, 7);
		return $ip === '::1' || (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false && str_starts_with($ip, '127.'));
	}

	/** Host header: one of HOSTS, with or without a port. */
	private static function localHost(string $host): bool
	{
		return in_array(strtolower((string)preg_replace('/:\d{1,5}$/D', '', $host)), self::HOSTS, true);
	}

	private static function localUrl(string $url): bool
	{
		$h = parse_url($url, PHP_URL_HOST);
		return is_string($h) && in_array(strtolower($h), self::HOSTS, true);
	}
}
