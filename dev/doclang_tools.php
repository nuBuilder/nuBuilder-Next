<?php
declare(strict_types=1);

/*
 * nuBuilder Next – helpers for translating the documentation, next to dev/doclang.php (which exports, checks and imports):
 *
 *   php dev/doclang_tools.php terms <lang> [out file]   everything a translator needs in one file: the rules (dev/doclang-guide.md), the
 *                                                       terms of the interface, binding decisions (dev/doclang-notes/<lang>.txt), samples
 *   php dev/doclang_tools.php links <lang> [fix]        links whose text repeats a heading: must be the translated heading
 *   php dev/doclang_tools.php labels <lang>             labels (<em>, <strong>) left in English although the interface has a text for them
 */
if (PHP_SAPI !== 'cli') exit(1);
define('NU_ROOT', dirname(__DIR__));
require NU_ROOT . '/core/nudoclang.php';

const TERMS = 'form|forms|record|records|list|lists|sub-form|lookup|object|objects|field|fields|tab|tabs|access level|access levels|permission item|'
	. 'permission items|admin role|admin roles|user|users|procedure|procedures|report|reports|dashboard|dashboards|widget|template|draft|drafts|design mode|'
	. 'start page|tile page|tile|tiles|home form|user home|browse list|edit form|custom page|custom pages|column|columns|row|filter|search|setting|settings|'
	. 'update|backup|backups|library packs|libraries|audit trail|log|debug results|webhook|webhooks|sql builder|e-mail|e-mail templates|notifications|'
	. 'translations|files|items|formats|themes|branding|global code|file manager|data import|data export|api clients|rest api|plugins|projects|'
	. 'validation rules|calendar|pivot|passkey|passkeys|password policy|ip access|security check|sign in|sign out|save|delete|clone|new|publish|discard|'
	. 'preview|undo|redo|history|recycle bin|recently used|favourites|developer mode|maintenance|compatibility check|code search|help pages|sample data|'
	. 'ai providers|prompt generator|table|view|primary key|foreign key|event|events|label|title|layout|width|height';

/** @return array<string, array{key: string, src: string, el: DOMElement, tags: array<int|string, string>}> every passage of the help pages by key */
function dt_passages(): array
{
	$out = [];
	foreach (glob(NU_ROOT . '/docs/pages/*.htm') ?: [] as $f) {
		foreach (NuDocLang::passages(NuDocLang::dom((string)file_get_contents($f))) as $p) $out[$p['key']] = $p;
	}
	return $out;
}

/** The interface texts of a language: [English => translation], one text per key. */
function dt_ui(string $lang): array
{
	$en = require NU_ROOT . '/lang/en.php';
	$tr = require NU_ROOT . "/lang/$lang.php";
	$out = [];
	foreach ($en as $k => $v) if (is_string($v) && isset($tr[$k]) && is_string($tr[$k])) $out[] = [$v, $tr[$k]];
	return $out;
}

function dt_terms(string $lang): string
{
	$ui = [];
	foreach (dt_ui($lang) as [$en, $tr]) $ui[mb_strtolower($en)][$tr] = ($ui[mb_strtolower($en)][$tr] ?? 0) + 1;
	$o = file_get_contents(NU_ROOT . '/dev/doclang-guide.md') . "\n\n# Terms (English = $lang), as the interface and the finished chapters use them\n";
	foreach (explode('|', TERMS) as $w) {
		if (!isset($ui[$w])) continue;
		arsort($ui[$w]);
		$o .= "$w = " . implode(' | ', array_slice(array_keys($ui[$w]), 0, 2)) . "\n";
	}
	$notes = NU_ROOT . "/dev/doclang-notes/$lang.txt";
	if (is_file($notes)) $o .= "\n# Decisions (binding)\n" . file_get_contents($notes);
	$o .= "\n# Finished passages – keep this style\n";
	$n = 0;
	foreach (glob(NU_ROOT . '/docs/pages/0[123]*.htm') ?: [] as $f) {
		$texts = NuDocLang::texts($lang, basename($f));
		foreach (NuDocLang::passages(NuDocLang::dom((string)file_get_contents($f))) as $p) {
			$t = $texts[$p['key']] ?? '';
			if ($t === '' || strlen($p['src']) <= 180 || strlen($p['src']) >= 420) continue;
			$o .= $p['src'] . "\n→ $t\n\n";
			$n++;
			break;
		}
		if ($n >= 14) break;
	}
	return $o;
}

/** The same words apart from their endings: a link inside a sentence may be inflected. */
function dt_same(string $a, string $b): bool
{
	$x = preg_split('~\s+~u', mb_strtolower($a)) ?: [];
	$y = preg_split('~\s+~u', mb_strtolower($b)) ?: [];
	if (count($x) !== count($y)) return false;
	foreach ($x as $i => $w) if (mb_substr($w, 0, 4) !== mb_substr($y[$i], 0, 4)) return false;
	return true;
}

function dt_links(string $lang, bool $fix): int
{
	$file = NuDocLang::file($lang, 'x');
	$texts = NuDocLang::texts($lang, 'x');
	$json = json_decode((string)file_get_contents($file), true);
	$all = dt_passages();
	$heads = [];                                              // id of a section => [English heading, translated heading]
	foreach ($all as $k => $p) {
		if (!in_array($p['el']->nodeName, ['h2', 'h3', 'h4'], true)) continue;
		for ($e = $p['el']; $e instanceof DOMElement; $e = $e->parentNode) {
			if ($e->getAttribute('id') !== '') $heads[$e->getAttribute('id')] ??= [trim($p['el']->textContent), $texts[$k] ?? null];
			if ($e->nodeName === 'section' || str_contains($e->getAttribute('class'), 'doc-sub')) break;
		}
	}
	$n = 0;
	foreach ($all as $k => $p) {
		$tr = $texts[$k] ?? '';
		if ($tr === '') continue;
		foreach ($p['tags'] as $t => $open) {
			if (!preg_match('/^a .*href="#([^"]+)"/', $open, $m) || ($heads[$m[1]][1] ?? null) === null) continue;
			if (!preg_match("~<$t>(.*?)</$t>~s", $p['src'], $a) || !preg_match("~<$t>(.*?)</$t>~s", $tr, $b)) continue;
			[$en, $want] = $heads[$m[1]];
			if (html_entity_decode(strip_tags($a[1])) !== $en || dt_same($b[1], $want) || str_starts_with(mb_strtolower($b[1]), mb_strtolower($want))) continue;
			if (++$n <= 12) echo "$a[1] | $b[1] | $want\n";
			$json[$k] = $tr = str_replace($b[0], "<$t>$want</$t>", $tr);
		}
	}
	if ($fix && $n) file_put_contents($file, json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n");
	return $n;
}

/** @return list<string> */
function dt_labels(string $lang): array
{
	$ui = [];
	foreach (dt_ui($lang) as [$en, $tr]) if (mb_strlen($en) < 70 && $en !== $tr) $ui[rtrim($en, '…: ')] = $tr;
	$texts = NuDocLang::texts($lang, 'x');
	$out = [];
	foreach (dt_passages() as $k => $p) {
		$t = $texts[$k] ?? '';
		if ($t === '') continue;
		preg_match_all('~<(em|strong)>([^<]{3,60})</\1>~u', $p['src'], $m);
		foreach (array_unique($m[2]) as $x) {
			$hit = $ui[rtrim(html_entity_decode($x), '…: ')] ?? '';
			if ($hit !== '' && preg_match('/[a-z]{3}/', $x) && str_contains($t, ">$x<")) $out[$x] = "$x => $hit ($k)";
		}
	}
	return array_values($out);
}

[$cmd, $lang] = [$argv[1] ?? '', $argv[2] ?? ''];
if (!in_array($cmd, ['terms', 'links', 'labels'], true) || !preg_match('/^[a-z]{2}$/', $lang) || $lang === 'en' || !is_file(NU_ROOT . "/lang/$lang.php")) {
	fwrite(STDERR, "usage: php dev/doclang_tools.php terms <lang> [out file] | links <lang> [fix] | labels <lang>\n");
	exit(2);
}
if ($cmd === 'terms') {
	$text = dt_terms($lang);
	if (($argv[3] ?? '') !== '') { file_put_contents($argv[3], $text); echo strlen($text), " bytes → $argv[3]\n"; } else echo $text;
} elseif ($cmd === 'links') {
	$n = dt_links($lang, ($argv[3] ?? '') === 'fix');
	echo "$lang: $n link texts differ from their heading", $n && ($argv[3] ?? '') === 'fix' ? ' – corrected' : '', "\n";
} else {
	$l = dt_labels($lang);
	echo implode("\n", $l), $l ? "\n" : '', "$lang: ", count($l), " labels left in English\n";
}
