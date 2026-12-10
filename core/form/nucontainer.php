<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * Content boxes as real containers in the absolute layout – stored in an object's sob_all_json "nunext" (nuBuilder Forte ignores it;
 * every position stays relative to the tab, so Forte shows the form as before):
 *   content box  container {fold, phone, fill} – on when the key is there; fold = the title folds the box (remembered per user),
 *                phone = one card on phones (the objects stacked inside it), fill = the box reaches the right edge of the form
 *   any object   box = sob_all_id of its content box (the same key the grid layout uses), anchor {h: l | r | s | c, v: t | b | s} –
 *                how the object follows a box that gets wider / taller (left / right / both = stretch / centre; top / bottom / both)
 * Membership counts only where the box is on the same tab and is a container; objects stay flat on the tab (no nesting in the page),
 * so form code that reads or sets top / left keeps tab coordinates.
 */
final class NuContainer
{
	public const H = ['l', 'r', 's', 'c'];
	public const V = ['t', 'b', 's'];

	/** {fold, phone, fill} with only the switches that are on; an empty object = on with nothing extra; null = not a container. */
	public static function cleanBox(mixed $c): ?array
	{
		if ($c === true || $c === 1 || $c === '1') return [];
		if (!is_array($c)) return null;
		$out = [];
		foreach (['fold', 'phone', 'fill'] as $k) if (!empty($c[$k])) $out[$k] = true;
		return $out;
	}

	/** {h, v} without the defaults (left, top); null = the default. */
	public static function cleanAnchor(mixed $a): ?array
	{
		if (!is_array($a)) return null;
		$out = [];
		if (in_array($a['h'] ?? '', self::H, true) && $a['h'] !== 'l') $out['h'] = (string)$a['h'];
		if (in_array($a['v'] ?? '', self::V, true) && $a['v'] !== 't') $out['v'] = (string)$a['v'];
		return $out ?: null;
	}

	/** The object's container settings, or null when it is no container (only content boxes can be one). */
	public static function boxOf(array $o): ?array
	{
		if (($o['sob_all_type'] ?? '') !== 'contentbox') return null;
		$n = NuFormMeta::nunextJson($o['sob_all_json'] ?? null);
		return array_key_exists('container', $n) ? (self::cleanBox($n['container']) ?? []) : null;
	}

	/**
	 * Containers of a list of objects (one tab or a whole form): box id => ['cfg' => …, 'tab' => …, 'members' => [member id => anchor]].
	 * A member must sit on the box's tab; an object naming a box that is not a container counts for nothing here.
	 * @return array<string, array{cfg: array, tab: string, members: array<string, array>}>
	 */
	public static function map(array $objects): array
	{
		$boxes = [];
		foreach ($objects as $o) {
			$cfg = self::boxOf($o);
			if ($cfg !== null) $boxes[(string)$o['sob_all_id']] = ['cfg' => $cfg, 'tab' => (string)$o['sob_all_zzzzsys_tab_id'], 'members' => []];
		}
		if (!$boxes) return [];
		foreach ($objects as $o) {
			$n = NuFormMeta::nunextJson($o['sob_all_json'] ?? null);
			$b = (string)($n['box'] ?? '');
			if ($b === '' || !isset($boxes[$b]) || $b === (string)$o['sob_all_id'] || $boxes[$b]['tab'] !== (string)$o['sob_all_zzzzsys_tab_id']) continue;
			if (($o['sob_all_type'] ?? '') === 'contentbox') continue;      // no boxes in boxes
			$boxes[$b]['members'][(string)$o['sob_all_id']] = self::cleanAnchor($n['anchor'] ?? null) ?? [];
		}
		return $boxes;
	}

	/**
	 * Drawing (= Tab key) order of one tab's objects: the objects of a container box stay together, at the place of the first of them,
	 * in their own order – the rest as given (content boxes first, as nuBuilder Forte draws them).
	 */
	public static function order(array $objects, array $map): array
	{
		if (!$map) return $objects;
		$owner = [];
		foreach ($map as $bid => $b) foreach (array_keys($b['members']) as $mid) $owner[(string)$mid] = $bid;
		$out = [];
		$done = [];
		foreach ($objects as $o) {
			$id = (string)$o['sob_all_id'];
			$bid = $owner[$id] ?? null;
			if ($bid === null) { $out[] = $o; continue; }
			if (isset($done[$bid])) continue;
			$done[$bid] = true;
			foreach ($objects as $m) if (($owner[(string)$m['sob_all_id']] ?? null) === $bid) $out[] = $m;
		}
		return $out;
	}

	/** Attributes of a wrapper in the absolute layout: data-nu-box on a container, data-nu-in-box + data-nu-anchor on its objects. */
	public static function attrs(array $o, array $map): string
	{
		$id = (string)$o['sob_all_id'];
		if (isset($map[$id])) {
			return ' data-nu-box="' . h(json_encode((object)$map[$id]['cfg'])) . '"';
		}
		foreach ($map as $bid => $b) {
			if (array_key_exists($id, $b['members'])) {
				$a = $b['members'][$id];
				return ' data-nu-in-box="' . h((string)$bid) . '" data-nu-anchor="' . h(($a['h'] ?? 'l') . ($a['v'] ?? 't')) . '"';
			}
		}
		return '';
	}
}
