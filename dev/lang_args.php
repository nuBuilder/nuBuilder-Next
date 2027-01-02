<?php
/* The placeholders of a text, for dev/check_lang.php and the unit tests. */
/** Argument number => type, as sprintf reads the text ("%2$s … %1$d" = [1 => d, 2 => s]); a % that is no placeholder ("40 % of") is left out. */
return static function (string $s): array {
	preg_match_all('/%(?:(\d+)\$)?(?:[-+0]|\'.)*\d*(?:\.\d+)?([sdfu])(?![a-z])/', str_replace('%%', '', $s), $m, PREG_SET_ORDER);
	$n = 0; $out = [];
	foreach ($m as $x) $out[$x[1] !== '' ? (int)$x[1] : ++$n][$x[2]] = true;
	ksort($out);
	return array_map(static fn(array $t): string => implode('', array_keys($t)), $out);
};
