<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * Objects shown on all tabs of a form – stored in an object's sob_all_json "nunext" (nuBuilder Forte ignores it and shows the object on its own tab):
 *   any object but a sub-form   alltabs above | top – in an area above the tabs, or below the tabs on top of each tab
 *   form (sfo_json nunext)      alltabs_sticky true – the areas stay in view while the page scrolls
 * Every object is drawn ONCE, in its area instead of its tab, so its id, value, events and checks stay as they are. The objects inside a content
 * box go with the box. Objects of a tab the user may not see stay there: the tab's access decides.
 */
final class NuAllTabs
{
	public const PLACES = ['above', 'top'];

	public static function clean(mixed $v, string $type): ?string
	{
		return $type !== 'subform' && is_string($v) && in_array($v, self::PLACES, true) ? $v : null;
	}

	/** The object's own setting, null = only its tab. */
	public static function placeOf(array $o): ?string
	{
		$n = $o['nunext'] ?? NuFormMeta::nunextJson($o['sob_all_json'] ?? null);
		return self::clean($n['alltabs'] ?? null, (string)($o['sob_all_type'] ?? ''));
	}

	/**
	 * Splits the objects of one tab: [objects that stay, ['above' => objects, 'top' => objects]]. A box decides for what is inside it.
	 * @return array{0: list<array>, 1: array<string, list<array>>}
	 */
	public static function split(array $objects, string $layout): array
	{
		$areas = ['above' => [], 'top' => []];
		$own = [];
		foreach ($objects as $o) if (($p = self::placeOf($o)) !== null) $own[(string)$o['zzzzsys_object_id']] = $p;
		if (!$own) return [array_values($objects), $areas];
		$parent = self::parents($objects, $layout);
		$rest = [];
		foreach ($objects as $o) {
			$place = null;
			$seen = [];
			for ($id = (string)$o['zzzzsys_object_id']; $id !== '' && !isset($seen[$id]); $id = $parent[$id] ?? '') {
				$seen[$id] = true;
				$place = $own[$id] ?? $place;               // the outermost box with a setting wins
			}
			if ($place === null) $rest[] = $o;
			else $areas[$place][] = $o;
		}
		return [$rest, $areas];
	}

	/** object id (zzzzsys_object_id) => id of the content box that holds it, '' = none. */
	private static function parents(array $objects, string $layout): array
	{
		if ($layout !== 'absolute') return NuLayout::parents($objects, $layout);
		$ids = [];
		foreach ($objects as $o) $ids[(string)$o['sob_all_id']] = (string)$o['zzzzsys_object_id'];
		$out = [];
		foreach (NuContainer::map($objects) as $box => $b) foreach (array_keys($b['members']) as $m) $out[$ids[(string)$m]] = $ids[(string)$box];
		return $out;
	}

	/** Absolute layout: free pixels above the first object – cut off by the canvas's margin, so every object keeps the coordinates of its tab. */
	public static function shift(array $objects): int
	{
		return $objects ? max(0, min(array_map(static fn($o) => (int)$o['sob_all_top'], $objects)) - 4) : 0;
	}

	public static function sticky(array $settings): bool
	{
		return ($settings['alltabs_sticky'] ?? null) === true;
	}

	/** The form setting of the design API: field alltabs_sticky '1' | '0'. */
	public static function keysIn(mixed $fields): array
	{
		if (!is_array($fields) || !array_key_exists('alltabs_sticky', $fields)) return [];
		return ['alltabs_sticky' => (string)$fields['alltabs_sticky'] === '1' ? true : null];
	}
}
