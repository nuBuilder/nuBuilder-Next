<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * A save is carried out once, also when its answer got lost on the way (phone without a signal) and the form sends it again: every save
 * of the form runtime has an id (save_id; the same content keeps it), the results of the last ones stay in the session. The session lock
 * makes a second request wait for the first, so "still running" cannot slip through. save_prev = ids without an answer whose content
 * was changed since: a new record or new sub-form rows of those must not be written a second time.
 */
final class NuSaveOnce
{
	private const KEEP = 10;
	private const SECONDS = 43200;
	private const MAX_BYTES = 100000;

	/** The answer for a repeated save, or null: carry it out. */
	public static function answer(string $formId, string $record, array $in): ?array
	{
		$hit = self::find($formId, $record, $in['save_id'] ?? null);
		if ($hit) return $hit['res'];
		foreach (array_slice(is_array($in['save_prev'] ?? null) ? $in['save_prev'] : [], 0, self::KEEP) as $id) {
			$hit = self::find($formId, $record, $id);
			if ($hit && $hit['adds']) return ['ok' => false, 'errors' => [], 'saved_before' => (string)($hit['res']['record_id'] ?? '')];
		}
		return null;
	}

	/** Remembers a save that went through. */
	public static function keep(string $formId, string $record, array $in, array $res): void
	{
		$id = $in['save_id'] ?? null;
		if (empty($res['ok']) || !self::valid($id) || session_status() !== PHP_SESSION_ACTIVE) return;
		if (strlen((string)json_encode($res, JSON_INVALID_UTF8_SUBSTITUTE)) > self::MAX_BYTES) {
			$res = array_intersect_key($res, ['ok' => 1, 'record_id' => 1, 'open_id' => 1]);
		}
		$all = array_filter((array)($_SESSION[NuSess::SAVED_ONCE] ?? []), static fn($x) => is_array($x) && $x['t'] > time() - self::SECONDS);
		$all[$id] = ['t' => time(), 'uid' => self::uid(), 'form' => $formId, 'record' => $record, 'adds' => self::adds($record, $in), 'res' => $res];
		$_SESSION[NuSess::SAVED_ONCE] = array_slice($all, -self::KEEP, null, true);
	}

	private static function find(string $formId, string $record, mixed $id): ?array
	{
		if (!self::valid($id)) return null;
		$x = $_SESSION[NuSess::SAVED_ONCE][$id] ?? null;
		return is_array($x) && $x['uid'] === self::uid() && $x['form'] === $formId && $x['record'] === $record && $x['t'] > time() - self::SECONDS ? $x : null;
	}

	/** Did this save add a record or sub-form rows? */
	private static function adds(string $record, array $in): bool
	{
		if ($record === '' || $record === '-1' || !empty($in['clone'])) return true;
		foreach ((array)($in['subforms'] ?? []) as $sf) {
			foreach ((array)($sf['rows'] ?? []) as $r) if (is_array($r) && (string)($r['pk'] ?? '') === '') return true;
		}
		return false;
	}

	/** Letters first: an id of digits only would become a number as array key. */
	private static function valid(mixed $id): bool
	{
		return is_string($id) && preg_match('/^(?=.*[a-z])[a-z0-9]{12,48}$/', $id) === 1;
	}

	private static function uid(): string
	{
		return (string)(NuAuth::user()['id'] ?? '');
	}
}
