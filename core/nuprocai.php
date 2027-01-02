<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * AI assistant of the procedure editor (pages/nuprocedures.php, assets/js/nuprocai.js, JSON route ?p=procai):
 *   prompt() – the text sent to the AI (or copied by hand): rules, the request, the procedure's code (or the selected lines),
 *              and on the first request of a conversation the context the user ticked (tables, test output, sample rows,
 *              hash variables, function reference)
 *   check()  – the AI's code merged into the procedure: PHP syntax, tables and columns its SQL names that do not exist
 * Nothing is saved here: the page puts a proposal into the editor only when the user applies it.
 */
final class NuProcAi
{
	public const MAX_CODE = 300000;
	public const MAX_TABLES = 12;
	public const SAMPLE_ROWS = 3;
	private const SQL_WORDS = ['select', 'dual', 'lateral', 'set', 'where', 'values', 'if', 'exists', 'not', 'table', 'into', 'from', 'join', 'only', 'ignore'];

	/** Who may use the assistant: the rights to change procedures (also without an AI service – the copy / paste route). */
	public static function canUse(): bool
	{
		$u = NuAuth::user();
		if (!$u || !empty($u['demo'])) return false;
		return !empty($u['globeadmin']) || NuAcl::can(NuAcl::FORM_PROCEDURE, 'save');
	}

	/** Data of the panel (assets/js/nuprocai.js), null when the user may not use it. */
	public static function client(): ?array
	{
		if (!self::canUse()) return null;
		$msg = [];
		foreach (['pai_title', 'pai_open', 'pai_close', 'pai_sent', 'pai_ctx_code', 'pai_ctx_sel', 'pai_ctx_ref', 'pai_ctx_test', 'pai_ctx_rows', 'pai_ctx_rows_tip',
			'pai_ctx_add_table', 'pai_ctx_table_tip', 'pai_empty', 'pai_empty_new', 'pai_req_label', 'pai_req_ph', 'pai_req_ph_new', 'pai_ask', 'pai_copy_prompt',
			'pai_paste', 'pai_paste_ph', 'pai_paste_use', 'pai_copied', 'pai_q_explain', 'pai_q_fix', 'pai_q_comments', 'pai_q_quote', 'pai_q_explain_req',
			'pai_q_fix_req', 'pai_q_comments_req', 'pai_q_quote_req', 'pai_q_fix_none', 'pai_change_sel', 'pai_change_all', 'pai_syntax_ok', 'pai_syntax_bad',
			'pai_apply', 'pai_applied', 'pai_show_all', 'pai_show_diff', 'pai_copy', 'pai_apply_note', 'pai_no_code', 'pai_same', 'pai_changed_since',
			'pai_changed_ask', 'pai_waiting', 'pai_cancel', 'pai_failed', 'pai_new_chat', 'pai_switched', 'pai_no_provider', 'pai_setup', 'pai_password', 'pai_unlock',
			'pai_you', 'pai_ai', 'pai_lines', 'pai_too_big', 'pai_tip'] as $k) $msg[$k] = t($k);
		$ai = NuAiProvider::available() ? NuAiProvider::usable('procedure') : [];
		return [
			'url' => nu_url('procai'), 'ask' => nu_url('aiask'), 'csrf' => nu_csrf_token(), 'configs' => $ai,
			'setup' => !$ai && NuAdmin::can('aiproviders', 'change') ? nu_url('aiproviders') : '',
			'tables' => self::allTables(), 'msg' => $msg,
		];
	}

	/** @return list<string> tables (and views) the assistant may name, without nuBuilder Next's own tables */
	public static function allTables(): array
	{
		try {
			$t = array_values(array_filter(nu_db()->tableNames(), static fn($n) => !str_starts_with(strtolower($n), 'zzzzsys_nunext_')));
		} catch (Throwable $ig) { nu_ignored($ig, 'table list for the procedure assistant'); return []; }
		natcasesort($t);
		return array_values($t);
	}

	/** The SQL of the code: the contents of PHP's string literals (all of the code when it does not parse). */
	public static function sqlText(string $code): string
	{
		try {
			$out = [];
			foreach (token_get_all("<?php\n" . $code, TOKEN_PARSE) as $tk) {
				if (is_array($tk) && in_array($tk[0], [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true)) $out[] = $tk[1];
			}
			return implode("\n", $out);
		} catch (Throwable) {
			return $code;   // expected for code with a syntax error: then every word counts
		}
	}

	/** @return list<string> names after FROM / JOIN / INTO / UPDATE / TABLE in the code's SQL (as written) */
	public static function namedTables(string $code): array
	{
		preg_match_all('/\b(?:FROM|JOIN|INTO|UPDATE|TABLE)\s+[`"\[]?([A-Za-z_][A-Za-z0-9_$]*)/i', self::sqlText($code), $m);
		$out = [];
		foreach ($m[1] as $n) {
			if (in_array(strtolower($n), self::SQL_WORDS, true)) continue;
			$out[strtolower($n)] = $n;
		}
		return array_values($out);
	}

	/** @return list<string> existing tables the code names (as stored), at most MAX_TABLES */
	public static function tablesIn(string $code): array
	{
		$have = [];
		foreach (self::allTables() as $t) $have[strtolower($t)] = $t;
		$out = [];
		foreach (self::namedTables($code) as $n) if (isset($have[strtolower($n)])) $out[] = $have[strtolower($n)];
		return array_slice(array_values(array_unique($out)), 0, self::MAX_TABLES);
	}

	/**
	 * The prompt. $in: request, code, part (the code the answer replaces: the selection or ''), from / to (lines of the part),
	 * js, test (test output), tables [], ref (bool), rows (bool), first (bool: a new conversation – context included), mode change|explain|new,
	 * proc (code – description).
	 */
	public static function prompt(array $in): string
	{
		$mode = in_array($in['mode'] ?? '', ['change', 'explain', 'new'], true) ? $in['mode'] : 'change';
		$code = (string)($in['code'] ?? '');
		$part = (string)($in['part'] ?? '');
		$from = (int)($in['from'] ?? 0);
		$to = (int)($in['to'] ?? 0);
		$sel = $part !== '' && $from > 0;
		$what = $sel ? "the selected lines {$from}–{$to}" : 'the whole procedure';
		$lang = NU_LANGS[nu_lang()][1] ?? 'English';
		$o = '';
		if (!empty($in['first'])) {
			$o .= "You help with a procedure of nuBuilder Next: PHP code that runs on the server (compatible with nuBuilder Forte 4.9; the code is stored without \"<?php\").\n";
			if (trim((string)($in['proc'] ?? '')) !== '') $o .= 'Procedure: ' . trim((string)$in['proc']) . "\n";
			$o .= "\n## Rules for every answer\n"
				. "- Write the explanation in $lang, short (a few sentences).\n"
				. "- When the request asks for a change or for new code: after the explanation, give exactly ONE fenced code block ```php with the complete new code of the part named in the request (\"the selected lines\" or \"the whole procedure\"), without \"<?php\". No other code block.\n"
				. "- Change only what the request needs; keep everything else exactly as it is, also comments and indentation.\n"
				. "- Use only PHP functions of PHP itself or of the function reference below, and only tables and columns of the table list. When a table or column the request needs does not exist, say so in the explanation.\n"
				. "- SQL: nuRunQuery with ? parameters for values; hash variables (#NAME#) are replaced as text before the code runs – put them in quotes ('#NAME#').\n"
				. "- When the request only asks a question or asks for an explanation, answer without a code block.\n";
		}
		$o .= "\n## Request\n" . trim((string)($in['request'] ?? '')) . "\n";
		if ($mode === 'explain') $o .= "\n(Explain only – no code block.)\n";
		elseif ($mode === 'new') $o .= "\n(Write the whole procedure.)\n";
		else $o .= "\n(The answer's code block replaces $what.)\n";
		$o .= "\n## " . (!empty($in['first']) ? 'Code of the procedure' : 'Current code of the procedure') . "\n" . ($code === '' ? "(empty)\n" : "```php\n" . rtrim($code) . "\n```\n");
		if ($sel) $o .= "\n## Selected lines {$from}–{$to}\n```php\n" . rtrim($part) . "\n```\n";
		if (!empty($in['first'])) {
			$js = trim((string)($in['js'] ?? ''));
			if ($js !== '') $o .= "\n## JavaScript of the procedure (runs in the browser before the PHP; nuOnProcedureRun())\n```js\n$js\n```\n";
			$test = trim((string)($in['test'] ?? ''));
			if ($test !== '') $o .= "\n## Result of the last test run\n```\n" . mb_substr($test, 0, 8000) . "\n```\n";
			$tables = array_values(array_intersect(self::allTables(), array_map('strval', (array)($in['tables'] ?? []))));
			if ($tables) {
				$o .= "\n## Tables (structure)\n" . NuFormSpec::schemaText('', 400, $tables) . "\n";
				if (!empty($in['rows'])) $o .= "\n## Sample rows (" . self::SAMPLE_ROWS . " per table)\n" . self::samples($tables);
			}
			if (!empty($in['ref'])) {
				$o .= "\n## Hash variables\n" . NuAiContext::hashText() . "\n";
				$o .= "\n## PHP functions of nuBuilder Next (compact)\n" . NuAiContext::functions('php', false) . "\n";
			}
		}
		return $o;
	}

	/** A few rows per table as text; secret-looking columns and hidden tables are left out. */
	public static function samples(array $tables): string
	{
		$db = nu_db();
		$out = '';
		foreach ($tables as $t) {
			if (in_array(strtolower($t), NuDemo::HIDDEN_TABLES, true) || str_starts_with(strtolower($t), 'zzzzsys_nunext_')) continue;
			try {
				$rows = $db->readOnly(fn() => $db->all($db->firstRows('SELECT * FROM ' . $db->quoteName($t), self::SAMPLE_ROWS)));
			} catch (Throwable $ig) { nu_ignored($ig, 'sample rows for the procedure assistant'); continue; }
			$out .= "\n### $t\n";
			if (!$rows) { $out .= "(no rows)\n"; continue; }
			foreach ($rows as $r) {
				$cells = [];
				foreach ($r as $k => $v) {
					if (NuSecurity::secretName((string)$k)) continue;
					$cells[] = $k . '=' . ($v === null ? 'NULL' : mb_strimwidth(str_replace(["\r", "\n"], ' ', (string)$v), 0, 80, '…'));
				}
				$out .= '- ' . implode(', ', $cells) . "\n";
			}
		}
		return $out;
	}

	/**
	 * Checks the code that would result: ['syntax' => [{line, msg}], 'warnings' => [text]].
	 * Warnings: tables the SQL names that do not exist; words with a table's column prefix (cus_…) that are no column of it.
	 */
	public static function check(string $code): array
	{
		$syntax = [];
		try { $tokens = token_get_all("<?php\n" . $code, TOKEN_PARSE); unset($tokens); }
		catch (ParseError $e) { $syntax[] = ['line' => max(1, $e->getLine() - 1), 'msg' => $e->getMessage()]; }
		catch (Throwable $e) { $syntax[] = ['line' => 1, 'msg' => $e->getMessage()]; }
		$warn = [];
		$have = [];
		foreach (self::allTables() as $t) $have[strtolower($t)] = $t;
		$used = [];
		foreach (self::namedTables($code) as $n) {
			if (str_contains($n, '#')) continue;
			if (isset($have[strtolower($n)])) $used[] = $have[strtolower($n)];
			elseif (!str_starts_with(strtolower($n), 'nu_') && !preg_match('/^(tmp|temp)/i', $n)) $warn[] = t('pai_w_table', $n);
		}
		$sql = self::sqlText($code);
		$db = nu_db();
		$allCols = [];
		$prefixes = [];
		foreach (array_unique($used) as $t) {
			try { $cols = array_keys($db->columns($t)); } catch (Throwable) { continue; }   // expected for a table that went away meanwhile
			foreach ($cols as $c) $allCols[strtolower($c)] = true;
			$p = self::prefix($cols);
			if ($p !== '') $prefixes[$p] = $t;
		}
		foreach ($prefixes as $p => $t) {
			if (!preg_match_all('/\b(' . preg_quote($p, '/') . '[A-Za-z0-9_]+)\b/i', $sql, $m)) continue;
			foreach (array_unique($m[1]) as $w) if (!isset($allCols[strtolower($w)])) $warn[] = t('pai_w_column', $t . '.' . $w);
		}
		return ['syntax' => $syntax, 'warnings' => array_values(array_unique($warn))];
	}

	/** The prefix most columns of a table share ("cus_"), '' when there is none. */
	public static function prefix(array $cols): string
	{
		$n = [];
		foreach ($cols as $c) if (preg_match('/^([a-z]{2,6}_)/i', (string)$c, $m)) $n[strtolower($m[1])] = ($n[strtolower($m[1])] ?? 0) + 1;
		if (!$n || count($cols) < 3) return '';
		arsort($n);
		$p = (string)array_key_first($n);
		return $n[$p] >= 0.6 * count($cols) && !in_array($p, ['nu_', 'id_'], true) ? $p : '';
	}
}
