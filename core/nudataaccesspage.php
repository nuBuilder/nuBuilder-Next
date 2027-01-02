<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/** The work of pages/nudataaccess.php (code review R7): its POST actions – the page reads the record, renders and shows the result. */
final class NuDataaccessPage
{
	/** The POST actions of pages/nudataaccess.php – $nuIn: the page's variables before them. */
	public static function post(array $nuIn): void
	{
		if (!nu_is_post()) return;
		['canSave' => $canSave, 'fields' => $fields, 'browse' => $browse, 'levels' => $levels, 'posted' => $posted, 'meta' => $meta] = $nuIn;
		if (!$canSave) { http_response_code(403); nu_fatal(t('err_forbidden'), t('err_forbidden_hint'), true); }
		$a = nu_post('action');
		$tab = ['save_fields' => 'fields', 'save_columns' => 'columns', 'save_level' => 'level'][$a] ?? 'fields';
		try {
			if ($a === 'save_level' && !isset($levels[nu_post('level')])) throw new RuntimeException(t('err_invalid'));
			NuSchema::ensure();                                      // no DDL inside the transaction
			$list = static fn(string $k): array => is_array($_POST[$k] ?? null) ? $_POST[$k] : [];
			$left = nu_db()->transaction(static function () use ($a, $fields, $browse, $posted, $list): array {
				NuFieldAccess::reset();                                // what is stored now, not what the page read before
				return match ($a) {
					'save_fields' => self::fields($fields, $list('rules'), $list('was'), $posted),
					'save_columns' => self::columns($browse, $list('cols'), $list('was'), $posted),
					'save_level' => self::level($fields, $browse, nu_post('level'), $list('lf'), $list('lc'), $list('was')),
					default => throw new RuntimeException(t('err_invalid')),
				};
			});
			if ($left) nu_flash('warning', t('da_changed_by_other', implode(', ', $left)));
			else nu_flash('success', t('da_saved'));
		} catch (Throwable $e) {
			nu_flash('danger', t('form_error') . ' ' . $e->getMessage());
		} finally {
			NuFieldAccess::reset();
		}
		nu_redirect(nu_url('dataaccess', ['f' => $meta->id, 'tab' => $tab, 'lvl' => $a === 'save_level' ? nu_post('level') : null]) . '#da_' . $tab);
	}

	/**
	 * May this entry be written? The page sent the signature of what it showed: unchanged here = nothing to do (somebody else's change
	 * stays), changed here and there = not written, its name goes to $left.
	 */
	private static function mine(string $was, string $now, string $new, string $name, array &$left): bool
	{
		if ($new === $now || $new === $was) return false;
		if ($was !== '' && $was !== $now) { $left[] = $name; return false; }
		return true;
	}

	/** @return list<string> fields somebody else changed meanwhile */
	private static function fields(array $fields, array $rules, array $was, callable $posted): array
	{
		$left = [];
		foreach ($fields as $oid => $o) {
			if (!isset($rules[$oid]) && !isset($was[$oid])) continue;
			$new = $posted(is_array($rules[$oid] ?? null) ? $rules[$oid] : []);
			if (self::mine(nu_scalar($was[$oid] ?? ''), NuFieldAccess::sig(NuFieldAccess::rulesOf($o)), NuFieldAccess::sig($new), (string)$o['sob_all_id'], $left)) NuFieldAccess::saveObject($o, $new);
		}
		return $left;
	}

	/** @return list<string> */
	private static function columns(array $browse, array $cols, array $was, callable $posted): array
	{
		$left = [];
		foreach ($cols as $bid => $c) {
			$bid = (string)$bid;
			if (!isset($browse[$bid]) || !is_array($c)) continue;
			$default = nu_scalar($c['default'] ?? 'show');
			$new = $posted(is_array($c['rules'] ?? null) ? $c['rules'] : [], true);
			$now = NuBrowseAccess::stored($bid);
			if (self::mine(nu_scalar($was[$bid] ?? ''), NuBrowseAccess::sig($now['default'], $now['rules']), NuBrowseAccess::sig($default, $new), self::title($browse[$bid]), $left)) {
				NuBrowseAccess::save($bid, $default, $new);
			}
		}
		return $left;
	}

	/** The rules of one access level: only the modes changed on the page; mask, condition and note of a rule stay. @return list<string> */
	private static function level(array $fields, array $browse, string $lvl, array $lf, array $lc, array $was): array
	{
		$left = [];
		// [rules with the new mode, mode now] – '' = no rule
		$set = static function (array $rules, string $mode) use ($lvl): array {
			$now = '';
			$out = [];
			foreach ($rules as $r) {
				if ($r['type'] !== 'access' || $r['subject'] !== $lvl) { $out[] = $r; continue; }
				$now = (string)$r['mode'];
				if ($mode !== '') $out[] = ['mode' => $mode] + $r;
			}
			if ($now === '' && $mode !== '') $out[] = ['type' => 'access', 'subject' => $lvl, 'mode' => $mode];
			return [$out, $now];
		};
		foreach ($lf as $oid => $mode) {
			$o = $fields[(string)$oid] ?? null;
			$mode = nu_scalar($mode);
			if ($o === null || ($mode !== '' && !in_array($mode, NuFieldAccess::MODES, true))) continue;
			[$rules, $now] = $set(NuFieldAccess::rulesOf($o), $mode);
			if (self::mine('=' . nu_scalar($was[$oid] ?? $now), '=' . $now, '=' . $mode, (string)$o['sob_all_id'], $left)) NuFieldAccess::saveObject($o, $rules);
		}
		foreach ($lc as $bid => $mode) {
			$bid = (string)$bid;
			$mode = nu_scalar($mode);
			if (!isset($browse[$bid]) || !in_array($mode, ['', 'show', 'hide'], true)) continue;
			$cur = NuBrowseAccess::stored($bid);
			[$rules, $now] = $set($cur['rules'], $mode);
			if (self::mine('=' . nu_scalar($was[$bid] ?? $now), '=' . $now, '=' . $mode, self::title($browse[$bid]), $left)) NuBrowseAccess::save($bid, $cur['default'], $rules);
		}
		return $left;
	}

	private static function title(array $b): string
	{
		return trim(strip_tags((string)$b['sbr_title'])) ?: (string)$b['sbr_display'];
	}
}
