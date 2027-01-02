<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * What a sample application created itself: its tables and custom user fields, in the setting row sample_own ({key: {tables, fields}}, written
 * before each is made). Only these are ever dropped. A table or field of the application that happens to have the same name stays, and the
 * sample is not installed next to it (foreign()).
 * Samples installed before this list existed: a table counts as the sample's when the sample is there and the table has the sample's columns;
 * a user field when nobody but the sample's users has a value in it.
 */
final class NuSampleOwn
{
	public const KEY = 'sample_own';

	/** @return array{tables: list<string>, fields: list<string>}|null null = installed before the list existed, or not installed */
	public static function of(string $key): ?array
	{
		$x = nu_setting_json(self::KEY)[$key] ?? null;
		return is_array($x) ? ['tables' => array_map('strval', (array)($x['tables'] ?? [])), 'fields' => array_map('strval', (array)($x['fields'] ?? []))] : null;
	}

	/** Notes that the sample is about to make a table or field ($kind tables | fields); '' starts an empty list. */
	public static function add(string $key, string $kind = '', string $name = ''): void
	{
		$all = nu_setting_json(self::KEY);
		$x = self::of($key) ?? ['tables' => [], 'fields' => []];
		if ($kind !== '' && !in_array($name, $x[$kind], true)) $x[$kind][] = $name;
		$all[$key] = $x;
		nu_setting_json_save(self::KEY, $all);
	}

	public static function forget(string $key): void
	{
		$all = nu_setting_json(self::KEY);
		if (!isset($all[$key])) return;
		unset($all[$key]);
		nu_setting_json_save(self::KEY, $all);
	}

	/**
	 * The sample's own tables that exist. @param array<string, array> $tables name => spec (columns) @param bool $there parts of the sample
	 * (its home form or other rows) are in the database @return list<string>
	 */
	public static function tables(string $key, array $tables, bool $there): array
	{
		$own = self::of($key);
		$db = nu_db();
		$out = [];
		foreach ($tables as $t => $spec) {
			$t = (string)$t;
			if (!$db->tableExists($t) || ($own !== null ? !in_array($t, $own['tables'], true) : !$there)) continue;
			// made again by hand with other columns: not the sample's any more. Half of the columns, because a sample may be an older version
			$have = array_change_key_case($db->columns($t), CASE_LOWER);
			$want = array_map(static fn(array $c): string => strtolower((string)$c['name']), (array)($spec['columns'] ?? []));
			$hit = count(array_filter($want, static fn(string $c): bool => isset($have[$c])));
			if (isset($have[strtolower($t . '_id')]) && $hit * 2 >= count($want)) $out[] = $t;
		}
		return $out;
	}

	/** Is this existing custom user field the sample's? @param list<string> $users ids of the sample's users */
	public static function field(string $key, string $code, array $users, bool $there): bool
	{
		$own = self::of($key);
		if ($own !== null) return in_array($code, $own['fields'], true);
		if (!$there) return false;
		$db = nu_db();
		$t = NuUserFields::EXT;
		if (!$db->tableExists($t) || !isset(array_change_key_case($db->columns($t), CASE_LOWER)[strtolower($code)])) return true;
		$c = NuDB::ident($code);
		$not = $users ? ' AND zzzzsys_user_id NOT IN (' . implode(',', array_fill(0, count($users), '?')) . ')' : '';
		return !(int)$db->value("SELECT COUNT(*) FROM $t WHERE $c IS NOT NULL$not", $users);
	}

	/** Stops when a table of that name is not the sample's – before anything is removed or made. @param array<string, array> $tables @param list<string> $own */
	public static function foreign(array $tables, array $own): void
	{
		foreach (array_keys($tables) as $t) if (!in_array((string)$t, $own, true) && nu_db()->tableExists((string)$t)) throw new RuntimeException(t('smp_err_table_exists', $t));
	}
}
