<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * A posted form, complete or not at all. PHP drops every field after max_input_vars (1000 by default) without a word, and a form larger than
 * post_max_size arrives empty: an access level with rights on many forms lost the rest of its rights. So a page with many fields sends them as
 * ONE field (nuapp.js, formdata → unpack()), a cut form is refused (problem()), and an edit form is measured before it is sent (maxBytes()).
 */
final class NuPostData
{
	/** The one field: JSON [[name, value], …] in the order of the form. */
	public const FIELD = 'nu_packed';

	/** $_POST from the packed field, as PHP would have read the fields (a[b][] …); files and fields beside it stay. */
	public static function unpack(): void
	{
		$json = $_POST[self::FIELD] ?? null;
		if (!is_string($json)) return;
		unset($_POST[self::FIELD]);
		$pairs = json_decode($json, true, 4);
		if (is_array($pairs)) $_POST = self::read($pairs, $_POST);
	}

	/** @param array<mixed> $pairs [[name, value], …] @param array<mixed> $into fields that are there already */
	public static function read(array $pairs, array $into = []): array
	{
		foreach ($pairs as $p) {
			if (!is_array($p) || !is_string($p[0] ?? null) || !is_string($p[1] ?? null)) continue;
			if (!preg_match('/^([^\[\]]+)((?:\[[^\[\]]*\]){0,8})$/', $p[0], $m)) continue;
			$at = &$into[strtr($m[1], '. ', '__')];
			preg_match_all('/\[([^\[\]]*)\]/', $m[2], $keys);
			foreach ($keys[1] as $k) {
				if (!is_array($at)) $at = [];
				if ($k === '') { $at[] = null; $at = &$at[array_key_last($at)]; } else $at = &$at[$k];
			}
			$at = $p[1];
			unset($at);
		}
		return $into;
	}

	/** Fields PHP takes at most in one form. */
	public static function maxFields(): int
	{
		return max(1, (int)(nu_ini_get('max_input_vars') ?: 1000));
	}

	/** Largest form PHP takes in bytes, 0 = no limit. */
	public static function maxBytes(): int
	{
		return NuUpdate::iniBytes('post_max_size');
	}

	/** Why the form that arrived is not the whole one; '' = it is. $start: PHP's own message of the start of the request (error_get_last()). */
	public static function problem(?array $start): string
	{
		$msg = (string)($start['message'] ?? '');
		if (str_contains($msg, 'POST Content-Length of')) return self::tooBig();
		if (str_contains($msg, 'Input variables exceeded') || str_contains($msg, 'body parts limit exceeded')) return t('post_cut_fields', self::maxFields());
		return '';
	}

	public static function tooBig(): string
	{
		return t('post_cut_size', nu_ini_get('post_max_size'));
	}
}
