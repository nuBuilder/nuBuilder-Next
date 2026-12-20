<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * Sign-in tickets for scripts outside nuBuilder Next's folder (nuBuilder Forte's folder, another sub-folder): the browser sends
 * nuBuilder Next's sign-in cookie only to its own folder, so a download or preview page of an application in Forte's folder cannot
 * see who is signed in. Form code adds a short-lived ticket to the link (nuNextTicket() in PHP and JavaScript, parameter nuticket);
 * the script checks it with nuexternal.php: NuNextUser::fromTicket().
 *
 * Ticket = base64url(JSON {v, u user id, s session key, e expiry, c scope}) "." base64url(HMAC-SHA256 with a key derived from
 * $nuConfigSecretKey). It is valid until it expires (at most an hour) and only while the session it was made in is signed in –
 * signing out, "Log out" of the globeadmin and the idle timeout end it. Without a secret key (16 characters or more) there are none.
 */
final class NuTicket
{
	public const PARAM   = 'nuticket';
	public const DEFAULT = 300;
	public const MAX     = 3600;

	public static function available(): bool
	{
		return strlen(trim((string)nu_cfg('nuConfigSecretKey'))) >= 16;
	}

	/** A ticket of the signed-in user; '' without a secret key, a user or a session (command line). */
	public static function create(int $seconds = self::DEFAULT, string $scope = ''): string
	{
		$u = NuAuth::user();
		if (!$u || !self::available() || PHP_SAPI === 'cli' || session_id() === '') return '';
		$payload = self::b64((string)json_encode(['v' => 1, 'u' => (string)$u['id'], 's' => NuSessions::key(),
			'e' => time() + max(10, min(self::MAX, $seconds)), 'c' => mb_substr($scope, 0, 64)], JSON_UNESCAPED_UNICODE));
		return $payload . '.' . self::b64(hash_hmac('sha256', $payload, self::key((string)nu_cfg('nuConfigSecretKey')), true));
	}

	/** The signing key: derived, so a ticket never shows anything signed with the secret key itself (auto-login, API tokens). */
	public static function key(string $secret): string
	{
		return hash_hmac('sha256', 'nunext-ticket', trim($secret), true);
	}

	private static function b64(string $s): string
	{
		return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
	}
}
