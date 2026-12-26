<?php
declare(strict_types=1);
/*
 * Translations of the documentation (core/nudoclang.php).
 *   php dev/doclang.php status [lang]                       translated / all passages per language (and per file with a language)
 *   php dev/doclang.php export <lang> <folder> [file …]     passages without a translation as text batches <folder>/<lang>-NN.txt
 *                                                           ("@@ <key>" + English; glossary of interface texts at the top)
 *   php dev/doclang.php check <lang> <answer.txt …>         answers in the same format: problems, nothing written
 *   php dev/doclang.php import <lang> <answer.txt …>        … and good ones stored in docs/lang/<lang>/
 *   php dev/doclang.php move <old.htm> …                    English corrected without a change of meaning: translations of the passages of
 *                                                           the old copy (same file name, same order) move to the corrected ones
 *   php dev/doclang.php prune                               drop translations whose English passage is gone
 */
if (PHP_SAPI !== 'cli') exit;
define('NU_ROOT', dirname(__DIR__));
require NU_ROOT . '/core/nudoclang.php';
const LANGS = ['de', 'fr', 'it', 'es', 'pt', 'nl', 'pl', 'ru', 'zh', 'ar'];
const BATCH = 14000;                                          // characters of English per batch

$toc = json_decode((string)file_get_contents(NU_ROOT . '/docs/toc.json'), true);
$files = ['nunext-tutorial.htm' => NU_ROOT . '/docs/nunext-tutorial.htm'];
$order = ['15-00-faq.htm'];
foreach ($toc['chapters'] as $c) foreach (array_merge([$c], $c['pages'] ?? []) as $p) $order[] = $p['file'];
foreach (array_unique($order) as $f) $files[$f] = NU_ROOT . '/docs/pages/' . $f;
$read = static fn(string $f): array => NuDocLang::passages(NuDocLang::dom((string)file_get_contents($files[$f])));
$answers = static function (array $paths): array {
	$out = [];
	foreach ($paths as $p) {
		foreach (preg_split('/^@@ /m', str_replace("\r", '', (string)file_get_contents($p))) ?: [] as $i => $b) {
			if ($i === 0 || !preg_match('/^([0-9a-f]{12})[^\n]*\n(.*)$/s', $b, $m)) continue;
			$out[$m[1]] = trim((string)preg_replace('/\s+/u', ' ', $m[2]));
		}
	}
	return $out;
};
$save = static function (string $lang, string $f, array $t): void {
	$to = NuDocLang::file($lang, $f);
	if (!$t) { if (is_file($to)) unlink($to); return; }
	if (!is_dir(dirname($to))) mkdir(dirname($to), 0775, true);
	file_put_contents($to, json_encode($t, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n");
};

$cmd = $argv[1] ?? 'status';
$lang = $argv[2] ?? '';
if ($cmd === 'status') {
	foreach ($lang !== '' ? [$lang] : LANGS as $l) {
		$a = $b = 0;
		foreach (array_keys($files) as $f) {
			[$x, $y] = NuDocLang::coverage($l, $f, (string)file_get_contents($files[$f]));
			$a += $x; $b += $y;
			if ($lang !== '') printf("  %-40s %5d / %5d\n", $f, $x, $y);
		}
		printf("%s  %5d / %5d passages (%d %%)\n", $l, $a, $b, (int)floor($a * 100 / max(1, $b)));
	}
	exit;
}
if ($cmd === 'prune') {
	$n = 0;
	$keys = [];
	foreach (array_keys($files) as $f) $keys[basename(NuDocLang::file('de', $f))] = ($keys[basename(NuDocLang::file('de', $f))] ?? []) + array_flip(array_column($read($f), 'key'));
	foreach (LANGS as $l) foreach (['nunext-tutorial.htm', '15-00-faq.htm'] as $f) {
		$t = NuDocLang::texts($l, $f);
		if (!$t) continue;
		$keep = array_intersect_key($t, $keys[basename(NuDocLang::file($l, $f))]);
		if (count($keep) !== count($t)) { $n += count($t) - count($keep); $save($l, $f, $keep); }
	}
	exit("$n translation(s) of changed passages removed\n");
}
if ($cmd === 'move') {
	$n = 0;
	foreach (array_slice($argv, 2) as $path) {
		$f = basename($path);
		$old = NuDocLang::passages(NuDocLang::dom((string)file_get_contents($path)));
		$new = $read($f);
		if (count($old) !== count($new)) { echo "$f: passages added or removed – translate again\n"; continue; }
		$still = array_flip(array_column($new, 'key'));
		foreach (LANGS as $l) {
			$t = NuDocLang::texts($l, $f);
			foreach ($old as $i => $o) {
				$p = $new[$i];
				if ($p['key'] === $o['key'] || !isset($t[$o['key']]) || isset($t[$p['key']])) continue;
				$x = NuDocLang::problem($p['src'], $t[$o['key']], isset($p['attr']));
				if ($x !== '') { echo "$l $f {$o['key']}: $x\n"; continue; }
				$t[$p['key']] = $t[$o['key']];
				if (!isset($still[$o['key']])) unset($t[$o['key']]);
				$n++;
			}
			$save($l, $f, $t);
			NuDocLang::forget();
		}
	}
	exit("$n translation(s) moved\n");
}
if (!in_array($lang, LANGS, true)) exit("language?\n");
if ($cmd === 'export') {
	$dir = $argv[3] ?? exit("folder?\n");
	if (!is_dir($dir)) mkdir($dir, 0775, true);
	$want = array_slice($argv, 4) ?: array_keys($files);
	// interface texts: English value => translation (short ones – labels, buttons, menu entries)
	$en = require NU_ROOT . '/lang/en.php';
	$tr = require NU_ROOT . "/lang/$lang.php";
	$ui = [];
	foreach ($en as $k => $v) if (is_string($v) && mb_strlen($v) <= 60 && isset($tr[$k])) $ui[$v][$tr[$k]] = ($ui[$v][$tr[$k]] ?? 0) + 1;
	$seen = []; $batches = []; $cur = []; $len = 0;
	foreach ($want as $f) {
		$have = NuDocLang::texts($lang, $f);
		foreach ($read($f) as $p) {
			if (isset($have[$p['key']]) || isset($seen[$p['key']])) continue;
			$seen[$p['key']] = true;
			if ($len > BATCH) { $batches[] = $cur; $cur = []; $len = 0; }
			$cur[] = [$p['key'], $f, $p['src']];
			$len += strlen($p['src']) + 20;
		}
	}
	if ($cur) $batches[] = $cur;
	foreach ($batches as $i => $b) {
		$all = implode("\n", array_column($b, 2));
		preg_match_all('~<(em|strong)>(.*?)</\1>~s', $all, $m);
		$gl = [];
		foreach ($m[2] as $term) foreach (preg_split('~\s*(?:→|/|,|·|▾|▸)\s*~u', html_entity_decode(strip_tags($term))) ?: [] as $x) {
			foreach ([$x, rtrim($x, '…'), $x . '…'] as $y) {
				if ($y !== '' && isset($ui[$y])) { arsort($ui[$y]); $gl[$y] = implode(' | ', array_slice(array_keys($ui[$y]), 0, 3)); break; }
			}
		}
		ksort($gl);
		$o = "## Interface texts used below (English = $lang)\n";
		foreach ($gl as $a => $x) $o .= "$a = $x\n";
		$o .= "\n## Passages\n";
		$last = '';
		foreach ($b as [$k, $f, $s]) { if ($f !== $last) { $o .= "\n### $f\n"; $last = $f; } $o .= "@@ $k\n$s\n"; }
		file_put_contents(sprintf('%s/%s-%02d.txt', $dir, $lang, $i + 1), $o);
	}
	exit(count($batches) . " batch(es), " . count($seen) . " passages\n");
}
if ($cmd === 'check' || $cmd === 'import') {
	$ans = $answers(array_slice($argv, 3));
	$bad = 0; $ok = []; $store = [];
	foreach (array_keys($files) as $f) {
		$to = NuDocLang::file($lang, $f);
		$store[$to] ??= [$f, NuDocLang::texts($lang, $f)];
		foreach ($read($f) as $p) {
			$k = $p['key'];
			if (!isset($ans[$k])) continue;
			if (!isset($ok[$k])) {
				$x = NuDocLang::problem($p['src'], $ans[$k], isset($p['attr']));
				$ok[$k] = $x === '';
				if ($x !== '') { $bad++; echo "@@ $k: $x\n"; }
			}
			if ($ok[$k]) $store[$to][1][$k] = $ans[$k];
		}
	}
	if ($cmd === 'import') foreach ($store as [$f, $t]) $save($lang, $f, $t);
	$used = $ok;
	$unknown = array_diff_key($ans, $used);
	foreach (array_keys($unknown) as $k) echo "@@ $k: no such passage\n";
	exit(count(array_filter($ok)) . " good, $bad with problems, " . count($unknown) . " unknown\n");
}
exit("status | export | check | import | move | prune\n");
