<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * Search – the list behind Ctrl+K (assets/js/nupalette.js, every page of the globeadmin) and the search field of the start
 * page (assets/js/nuhome.js): tiles of the start page, the pages and actions behind them (NuHome::subTiles), own tiles, forms,
 * procedures and reports. ?p=palette answers it as JSON. Each entry also carries its English words, so "Benutzer" and "users" both find
 * the users page.
 */
final class NuPalette
{
	/** @return list<array{id: string, label: string, group: string, icon: string, url?: string, post?: string, kw: string}> */
	public static function items(): array
	{
		if (!NuAdmin::any()) return self::mine();
		$items = self::build();
		// English words of the same entries (searching in English works in every language)
		$prev = [$_SESSION[NuSess::LANG] ?? null, $_SESSION[NuSess::LANG_VARIANT] ?? null];
		if (nu_lang() !== 'en') {
			nu_set_lang('en-GB');
			try {
				$en = array_column(self::build(true), 'label', 'id');
			} finally {
				if ($prev[0] === null) unset($_SESSION[NuSess::LANG]); else $_SESSION[NuSess::LANG] = $prev[0];
				if ($prev[1] === null) unset($_SESSION[NuSess::LANG_VARIANT]); else $_SESSION[NuSess::LANG_VARIANT] = $prev[1];
			}
			foreach ($items as &$it) if (isset($en[$it['id']]) && $en[$it['id']] !== $it['label']) $it['kw'] = trim($it['kw'] . ' ' . $en[$it['id']]);
			unset($it);
		}
		return $items;
	}

	/** A user without an admin role: the tiles of the own tile page (forms, reports, links – also the ones hidden there) and the help pages. */
	private static function mine(): array
	{
		$keep = NuHome::target();
		if ($keep === null) NuHome::forLevel((string)(NuAuth::user()['access_id'] ?? ''), false);
		$layout = NuHome::layout();
		$out = [];
		foreach (array_keys((array)$layout['custom']) as $k) {
			if (!NuHome::visible((string)$k, $layout)) continue;
			$r = NuHome::resolve((string)$k, $layout);
			if (!$r || !$r['href'] || !empty($r['maint'])) continue;
			$out[] = self::entry('t:' . $k, (string)$r['label'], t($r['kind'] === 'report' ? 'pal_group_reports' : ($r['kind'] === 'form' ? 'pal_group_forms' : 'pal_group_own')),
				(string)$r['icon'], ['url' => (string)$r['href']], (string)$r['hint']);
		}
		return self::helpPages($out);
	}

	/** The user help pages this user may read. */
	private static function helpPages(array $out): array
	{
		try {
			$hb = NuUserHelp::bases();
			foreach (NuUserHelp::readableCodes() as $hc => $_) $out[] = self::entry('h:' . $hc, NuUserHelp::titleOf((string)$hc), t('uh_title'), 'bi-question-circle',
				['url' => nu_url('userhelp', ['c' => (string)$hc])], trim((string)($hb[$hc]['keywords'] ?? '')));
		} catch (Throwable $ig) { nu_ignored($ig, 'no help table yet'); }
		return $out;
	}

	private static function build(bool $labelsOnly = false): array
	{
		$out = [];
		$add = static function (string $id, string $label, string $group, string $icon, array $target, string $kw = '') use (&$out): void {
			$out[] = ['id' => $id, 'label' => $label, 'group' => $group, 'icon' => $icon, 'kw' => $kw] + $target;
		};
		$cat = NuHome::catalog();
		$gPages = t('pal_group_pages');
		$layout = NuHome::layout();
		$ga = (bool)NuAuth::user()['globeadmin'];                // admin roles: only what the role and the access level allow
		foreach ($cat as $k => [$route, $icon, $label, $hint]) {
			if (!$ga && !NuHome::visible($k, $layout)) continue;
			$target = is_array($route) && isset($route['post']) ? ['post' => (string)$route['post']] : ['url' => is_array($route) ? nu_url($route[0], $route[1]) : nu_url($route)];
			$add('t:' . $k, $label, $gPages, $icon, $target, $hint);
		}
		foreach (NuHome::subTiles() as $k => [$url, $icon, $label, $parent]) {
			if (isset($cat[$k])) continue;                          // a tile of its own (CSV import, logged-in users): listed above
			if (!$ga && !NuHome::visible($k, $layout)) continue;
			$add('t:' . $k, $label, $cat[$parent][2] ?? $gPages, $icon, ['url' => $url]);
		}
		if ($labelsOnly) return $out;
		foreach ((array)$layout['custom'] as $k => $c) {
			if (!$ga && !NuHome::visible((string)$k, $layout)) continue;
			$r = NuHome::resolve((string)$k, $layout);
			if ($r && $r['href']) $add('t:' . $k, (string)$r['label'], t('pal_group_own'), (string)$r['icon'], ['url' => (string)$r['href']], (string)$r['hint']);
		}
		$out = self::helpPages($out);
		$db = nu_db();
		foreach (nu_forms() as $id => $f) {
			if ($f['type'] === 'subform' || $f['system']) continue;    // nuBuilder's own forms: reached through the pages above
			if (!$ga && !NuAcl::can((string)$id)) continue;
			$st = NuFormStatus::of((string)$id);                          // archived forms only for those who may open them, maintenance named
			if ($st === NuFormStatus::ARCHIVED && NuFormStatus::blocked($st)) continue;
			$add('f:' . $id, self::name((string)$f['description'], (string)$f['code']), t('pal_group_forms'), 'bi-ui-checks-grid',
				['url' => nu_url('form', ['f' => (string)$id])], $f['code'] . ($st === NuFormStatus::MAINT ? ' · ' . t('builder_status_2') : ''));
		}
		if (!$ga && !NuAcl::can(NuAcl::FORM_PROCEDURE)) return self::reports($out, $ga);
		try {
			foreach ($db->all('SELECT zzzzsys_php_id, sph_code, sph_description FROM zzzzsys_php WHERE ' . NuProcedure::listCondition() . ' ORDER BY sph_code') as $p) {
				$add('p:' . $p['zzzzsys_php_id'], self::name((string)$p['sph_description'], (string)$p['sph_code']), t('pal_group_procedures'), 'bi-filetype-php',
					['url' => nu_url('procedures', ['id' => (string)$p['zzzzsys_php_id']])], (string)$p['sph_code']);
			}
		} catch (Throwable $ig) { nu_ignored($ig, 'no procedures table'); }
		return self::reports($out, $ga);
	}

	/** A description that says nothing ("-", "....", empty – no letter or digit) gives way to the code. */
	private static function name(string $desc, string $code): string
	{
		$desc = trim($desc);
		return $desc !== '' && preg_match('/[\p{L}\p{N}]/u', $desc) ? $desc : ($code !== '' ? $code : $desc);
	}

	private static function entry(string $id, string $label, string $group, string $icon, array $target, string $kw = ''): array
	{
		return ['id' => $id, 'label' => $label, 'group' => $group, 'icon' => $icon, 'kw' => $kw] + $target;
	}

	private static function reports(array $out, bool $ga): array
	{
		if (!$ga && !NuAcl::can(NuAcl::FORM_REPORT)) return $out;
		$db = nu_db();
		try {
			if ($db->tableExists(NuReport::TABLE)) {
				foreach ($db->all('SELECT zzzzsys_report_id, sre_code, sre_description FROM zzzzsys_report ORDER BY sre_code') as $r) {
					$out[] = self::entry('r:' . $r['zzzzsys_report_id'], self::name((string)$r['sre_description'], (string)$r['sre_code']), t('pal_group_reports'), 'bi-file-earmark-richtext',
						['url' => nu_url('reports', ['id' => (string)$r['zzzzsys_report_id']])], (string)$r['sre_code']);
				}
			}
		} catch (Throwable $ig) { nu_ignored($ig, 'no reports'); }
		return $out;
	}
}
