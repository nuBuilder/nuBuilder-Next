<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * CSV import into a database table (globeadmin, Admin tools → CSV import, pages/nuimport.php + assets/js/nuimport.js).
 *
 * - The upload is converted to UTF-8 (BOM, UTF-16, Windows-1252) and kept as a private temp file for this session only.
 * - Columns are mapped to CSV columns, a fixed value or a generated nuID(); dates, numbers and yes/no are converted per column.
 * - Every value goes through prepared statements; only existing base tables outside zzzzsys_ can be written.
 * - check() runs the complete import inside a transaction and rolls it back: it reports exactly what import() will do,
 *   including database errors (duplicate keys, foreign keys). import() either writes all rows or – "stop on error" – nothing.
 */
final class NuImport
{
	public const SESSION = NuSess::IMPORT;
	public const MAX_ROWS = 200000;
	public const MAX_ERRORS = 300;
	public const DELIMITERS = [',' => 'comma', ';' => 'semicolon', "\t" => 'tab', '|' => 'pipe'];
	/** Users: a target of its own – the same checks as the user form, never a plain write into zzzzsys_user. */
	public const USERS = 'zzzzsys_user';

	// ------------------------------------------------------------------ file

	public static function maxBytes(): int
	{
		return max(1, (int)(nu_cfg('nuConfigImportMaxMB') ?? 20) ?: 20) * 1024 * 1024;
	}

	private static function dir(): string
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\') . '/nunext_import';
		if (!is_dir($dir)) @mkdir($dir, 0700, true);
		foreach (glob($dir . '/*') ?: [] as $f) if (is_file($f) && @filemtime($f) < time() - 86400) @unlink($f);   // leftovers older than a day (CSV and spreadsheets)
		return $dir;
	}

	/** Files a session keeps at the same time: every browser tab works on its own. */
	private const KEEP = 5;
	/** Key column => the file this request is about ('' = the one uploaded last). */
	private static string $id = '';
	/** Heading of the last, empty column of a file made for re-import (NuDataExport): the values are read by its rules. */
	public const PROFILE = 'nunext-reimport-1';
	/** A formula without a saved result (never calculated here): an error of its row instead of an empty value. */
	public const NO_RESULT = "\x1AFORMULA";

	/** @return array<string, array> id => info, the newest last */
	private static function files(): array
	{
		$s = $_SESSION[self::SESSION] ?? null;
		return is_array($s) ? array_filter($s, static fn($x) => is_array($x) && isset($x['id'])) : [];
	}

	/**
	 * The file and the state of it a request means: every upload has an id, every change of its sheet or encoding a new revision. What was
	 * checked is what is imported – also with several tabs. Without an id: the file uploaded last. @throws RuntimeException imp_err_stale
	 */
	public static function select(string $id, string $rev = ''): void
	{
		self::$id = '';
		if ($id === '') return;
		$f = self::files()[$id] ?? null;
		if (!$f) throw new RuntimeException(t('imp_err_nofile'));
		if ($rev !== '' && $rev !== (string)$f['rev']) throw new RuntimeException(t('imp_err_stale'));
		self::$id = $id;
	}

	private static function info(): ?array
	{
		$all = self::files();
		return self::$id !== '' ? ($all[self::$id] ?? null) : (end($all) ?: null);
	}

	/** Stores a new or changed file of this session. @return array its info */
	private static function put(array $info): array
	{
		$all = self::files();
		if (!isset($info['id'])) $info = ['id' => bin2hex(random_bytes(8)), 'rev' => 0] + $info;
		$info['rev']++;
		$all[$info['id']] = $info;
		while (count($all) > self::KEEP) self::unlinkAll((array)array_shift($all));
		$_SESSION[self::SESSION] = $all;
		self::$id = $info['id'];
		return $info;
	}

	private static function unlinkAll(array $info): void
	{
		foreach (['file', 'src', 'raw'] as $k) if (($info[$k] ?? '') !== '' && is_file((string)$info[$k])) @unlink((string)$info[$k]);
	}

	/** The uploaded file (or null). */
	public static function current(): ?array
	{
		$s = self::info();
		return $s && is_file((string)($s['file'] ?? '')) ? $s : null;
	}

	public static function discard(): void
	{
		$s = self::info();
		if (!$s) return;
		self::unlinkAll($s);
		unset($_SESSION[self::SESSION][$s['id']]);
		self::$id = '';
	}

	/** Encodings that can be chosen when the automatic one is wrong: key => iconv name. */
	public const ENCODINGS = ['utf-8' => 'UTF-8', 'windows-1252' => 'WINDOWS-1252', 'windows-1250' => 'WINDOWS-1250', 'windows-1251' => 'WINDOWS-1251',
		'iso-8859-15' => 'ISO-8859-15', 'cp850' => 'CP850', 'macintosh' => 'MACINTOSH', 'utf-16le' => 'UTF-16LE', 'utf-16be' => 'UTF-16BE'];

	/** Stores an uploaded file ($_FILES entry) as UTF-8 temp file. @return array session info */
	public static function upload(array $f): array
	{
		if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$f['tmp_name'])) {
			throw new RuntimeException(t(in_array($f['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'imp_err_size' : 'imp_err_upload', self::maxBytes() >> 20));
		}
		if ((int)$f['size'] > self::maxBytes()) throw new RuntimeException(t('imp_err_size', self::maxBytes() >> 20));
		$ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
		if (in_array($ext, NuSpreadsheet::EXTS, true)) return self::uploadSheet($f, $ext);   // Excel / OpenDocument
		if (!in_array($ext, ['csv', 'txt', 'tsv', 'tab'], true)) throw new RuntimeException(t(NuSpreadsheet::available() ? 'imp_err_type_xlsx' : 'imp_err_type'));
		$raw = (string)file_get_contents((string)$f['tmp_name']);
		if (str_contains(substr($raw, 0, 4096), "\0") && !preg_match('/^(\xFF\xFE|\xFE\xFF)/', $raw)) throw new RuntimeException(t('imp_err_type'));
		return self::store($raw, '', ['name' => mb_substr(basename((string)$f['name']), 0, 200), 'size' => (int)$f['size'], 'ext' => $ext]);
	}

	/** The uploaded text file read with another encoding ('' = automatic). @return array session info */
	public static function recode(string $enc): array
	{
		$s = self::info();
		if (!$s || !is_file((string)($s['raw'] ?? ''))) throw new RuntimeException(t('imp_err_nofile'));
		return self::store((string)file_get_contents((string)$s['raw']), isset(self::ENCODINGS[$enc]) ? $enc : '', $s);
	}

	/** Raw bytes → the UTF-8 file the import reads, and the bytes as they came (for another encoding). */
	private static function store(string $raw, string $enc, array $info): array
	{
		if ($enc !== '') {
			$text = @iconv(self::ENCODINGS[$enc], 'UTF-8', $raw);
			if ($text === false) throw new RuntimeException(t('imp_err_encoding', self::ENCODINGS[$enc]));
			$text = (string)preg_replace('/^\x{FEFF}/u', '', $text);
			$label = self::ENCODINGS[$enc];
		} else {
			[$text, $label] = self::toUtf8($raw);
		}
		if (!str_contains($text, "\n")) $text = str_replace("\r", "\n", $text);      // old Mac line ends; Windows ones are read as they are (also inside a text)
		if (trim($text) === '') throw new RuntimeException(t('imp_err_empty'));
		foreach (['file' => $text, 'raw' => $raw] as $k => $data) {
			if ($k === 'raw' && isset($info['raw'])) continue;
			$path = (string)($info[$k] ?? '') ?: self::dir() . '/' . bin2hex(random_bytes(16)) . ($k === 'raw' ? '.raw' : '.csv');
			if (file_put_contents($path, $data) !== strlen($data)) throw new RuntimeException(t('imp_err_upload', 0));
			@chmod($path, 0600);
			$info[$k] = $path;
		}
		return self::put(['encoding' => $label, 'enc' => $enc, 'delimiter' => self::detectDelimiter((string)$info['file'], in_array($info['ext'] ?? '', ['tsv', 'tab'], true))] + $info);
	}

	/** An Excel / OpenDocument file: kept as it is, its first sheet with data written as CSV – the rest of the import reads that CSV. */
	private static function uploadSheet(array $f, string $ext): array
	{
		if (!NuSpreadsheet::available()) throw new RuntimeException(NuSpreadsheet::problem());
		$max = min(self::maxBytes(), NuSpreadsheet::maxBytes($ext));   // the sheet itself is checked against the memory when it is read
		if ((int)$f['size'] > $max) throw new RuntimeException(t($max < self::maxBytes() ? 'pss_err_xls_size' : 'imp_err_size', max(1, $max >> 20)));
		$src = self::dir() . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
		if (!@move_uploaded_file((string)$f['tmp_name'], $src) && !@copy((string)$f['tmp_name'], $src)) throw new RuntimeException(t('imp_err_upload', 0));
		@chmod($src, 0600);
		return self::openBook(['file' => '', 'src' => $src, 'ext' => $ext, 'name' => mb_substr(basename((string)$f['name']), 0, 200), 'size' => (int)$f['size'],
			'encoding' => $ext === 'ods' ? 'OpenDocument' : 'Excel', 'delimiter' => ',', 'sheets' => [], 'sheet' => 0]);
	}

	/** A workbook: the first sheet that can be read and holds data (an empty or too large one does not keep the others away). */
	public static function openBook(array $info): array
	{
		try {
			$n = count(NuSpreadsheet::sheets((string)$info['src'], (string)$info['ext']));
			$why = null;
			for ($i = 0; $i < min($n, 20); $i++) {
				try { return self::readSheet($info, $i); } catch (RuntimeException $e) { $why ??= $e; }
			}
			throw $why ?? new RuntimeException(t('imp_err_sheet'));
		} catch (Throwable $e) {
			self::unlinkAll($info);
			throw $e;
		}
	}

	/** Writes sheet $i of the uploaded spreadsheet as the CSV the import reads; when that fails, the sheet chosen before stays. @return array session info */
	public static function chooseSheet(int $i): array
	{
		$s = self::info();
		if (!$s || !is_file((string)($s['src'] ?? ''))) throw new RuntimeException(t('imp_err_nofile'));
		return self::readSheet($s, $i);
	}

	private static function readSheet(array $s, int $i): array
	{
		$notes = ['mark' => self::NO_RESULT];
		$data = NuSpreadsheet::read((string)$s['src'], $i, (string)$s['ext'], self::MAX_ROWS + 1, $notes);      // + the headings
		if ($data['truncated']) throw new RuntimeException(t('imp_err_rows', self::MAX_ROWS));
		if (!array_filter($data['rows'], static fn($r) => implode('', $r) !== '')) throw new RuntimeException(t('imp_err_empty_sheet', $data['sheets'][$data['sheet']] ?? ''));
		$path = (string)($s['file'] ?? '') !== '' ? (string)$s['file'] : self::dir() . '/' . bin2hex(random_bytes(16)) . '.csv';
		$h = fopen($path . '.new', 'w');
		if ($h === false) throw new RuntimeException(t('imp_err_upload', 0));
		$width = max(array_map('count', $data['rows']));
		$ok = true;
		foreach ($data['rows'] as $r) $ok = $ok && fputcsv($h, array_pad($r, $width, ''), ',', '"', '') !== false;   // an empty cell is an empty value, not a missing one
		if (!fclose($h) || !$ok || !rename($path . '.new', $path)) { @unlink($path . '.new'); throw new RuntimeException(t('imp_err_upload', 0)); }
		@chmod($path, 0600);
		$hints = [];
		if (!empty($notes['cols'])) $hints[] = t('imp_note_cols', NuSpreadsheet::MAX_COLS);
		if (!empty($notes['rows'])) $hints[] = t('imp_note_rows', self::MAX_ROWS);
		if (!empty($notes['formulas'])) $hints[] = t('imp_note_formulas', (int)$notes['formulas'], (string)$notes['first']);
		return self::put(['file' => $path, 'sheets' => $data['sheets'], 'sheet' => $data['sheet'], 'delimiter' => ',', 'hints' => $hints] + $s);
	}

	/** @return array{0: string, 1: string} UTF-8 text without BOM, source encoding */
	private static function toUtf8(string $raw): array
	{
		if (str_starts_with($raw, "\xEF\xBB\xBF")) return [substr($raw, 3), 'UTF-8 (BOM)'];
		if (str_starts_with($raw, "\xFF\xFE")) return [mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16LE'), 'UTF-16 LE'];
		if (str_starts_with($raw, "\xFE\xFF")) return [mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16BE'), 'UTF-16 BE'];
		if (mb_check_encoding($raw, 'UTF-8')) return [$raw, 'UTF-8'];
		return [mb_convert_encoding($raw, 'UTF-8', 'Windows-1252'), 'Windows-1252'];   // Excel "CSV" on Windows
	}

	/** Separator with the most consistent column count over the first records – complete ones: a text may span lines. $tab: a .tsv / .tab file. */
	public static function detectDelimiter(string $path, bool $tab = false): string
	{
		$best = ','; $bestScore = -1;
		foreach (array_keys(self::DELIMITERS) as $d) {
			$counts = [];
			$h = fopen($path, 'r');
			while ($h && count($counts) < 25 && ($r = fgetcsv($h, null, $d, '"', '')) !== false) if ($r !== [null] && trim(implode('', $r)) !== '') $counts[] = count($r);
			if ($h) fclose($h);
			if (!$counts) continue;
			$freq = array_count_values($counts);
			arsort($freq);
			$mode = (int)array_key_first($freq);
			if ($mode < 2) continue;
			if ($tab && $d === "\t") return $d;
			$score = $freq[$mode] / count($counts) * 100 + min($mode, 30);   // consistency first, then more columns
			if ($score > $bestScore) { $bestScore = $score; $best = $d; }
		}
		return $best;
	}

	/** Normalised reading options from a request. */
	public static function readOptions(array $in): array
	{
		if (!empty(self::current()['src'])) return ['delimiter' => ',', 'quote' => '"', 'header' => (string)($in['header'] ?? '1') !== '0'];      // a sheet: written here
		$d = (string)($in['delimiter'] ?? '');
		$d = $d === 'tab' || $d === '\t' ? "\t" : $d;
		if ($d !== '' && strlen($d) > 1) throw new RuntimeException(t('imp_err_delimiter', $d));      // one byte: what PHP can read
		if ($d === '') $d = (string)(self::current()['delimiter'] ?? ',');
		$q = (string)($in['quote'] ?? '"');
		$q = in_array($q, ['"', "'"], true) ? $q : '"';
		return ['delimiter' => $d, 'quote' => $q, 'header' => (string)($in['header'] ?? '1') !== '0'];
	}

	/** Rows of the file: generator of [line number, cells]; empty lines are skipped. */
	public static function rows(array $o): Generator
	{
		$s = self::current();
		if (!$s) throw new RuntimeException(t('imp_err_nofile'));
		$h = fopen($s['file'], 'r');
		$n = 0;
		$left = self::MAX_ROWS + ($o['header'] ? 1 : 0);                  // records, without the headings and empty lines
		try {
			while (($r = fgetcsv($h, null, $o['delimiter'], $o['quote'], '')) !== false) {
				$n++;
				if ($r === [null] || implode('', array_map('trim', array_map('strval', $r))) === '') continue;
				if ($left-- <= 0) throw new RuntimeException(t('imp_err_rows', self::MAX_ROWS));
				yield [$n, array_map(static fn($v) => (string)$v, $r)];
			}
		} finally {
			fclose($h);
		}
	}

	/** Headers, first rows, row count and per CSV column a detected date format. */
	public static function preview(array $o): array
	{
		$headers = null; $rows = []; $count = 0; $width = 0; $samples = []; $short = $long = 0; $line1 = 0;
		foreach (self::rows($o) as [$line, $r]) {
			if ($headers === null && $o['header']) { $headers = $r; continue; }
			$count++;
			$width = max($width, count($r));
			if ($headers !== null && count($r) !== count($headers)) { count($r) < count($headers) ? $short++ : $long++; $line1 = $line1 ?: $line; }
			if (count($rows) < 10) $rows[] = array_map(static fn($v) => $v === self::NO_RESULT ? '= ?' : $v, $r);
			foreach ($r as $i => $v) if (trim($v) !== '' && count($samples[$i] ?? []) < 40) $samples[$i][] = trim($v);
		}
		$width = max($width, count($headers ?? []));
		$names = [];
		for ($i = 0; $i < $width; $i++) {
			$h = trim((string)($headers[$i] ?? ''));
			$names[] = $h !== '' ? $h : t('imp_col_n', $i + 1);
		}
		$dates = [];
		for ($i = 0; $i < $width; $i++) $dates[] = self::detectDateFormat($samples[$i] ?? []);
		$profile = $headers !== null && in_array(self::PROFILE, $names, true);
		$notes = (array)(self::current()['hints'] ?? []);
		if ($short) $notes[] = t('imp_note_short', $short, $line1);
		if ($long) $notes[] = t('imp_note_long', $long, $line1);
		$decimal = self::detectDecimal(array_merge([], ...array_values($samples)));
		if (!$profile) foreach ($samples as $i => $v) {
			if (($x = self::ambiguousNumber($v)) !== '') $notes[] = t('imp_note_number', $names[$i], $x, $decimal === ',' ? str_replace(',', '.', str_replace('.', '', $x)) : str_replace(',', '', $x));
			if (($x = self::ambiguousDate($v)) !== '') $notes[] = t('imp_note_date', $names[$i], $x);
		}
		return ['headers' => $names, 'rows' => $rows, 'count' => $count, 'dates' => $dates, 'decimal' => $decimal, 'notes' => array_slice($notes, 0, 12), 'profile' => $profile];
	}

	/** A column whose numbers all look like 1,234: thousands or three decimals? The first one, '' when it is clear. */
	private static function ambiguousNumber(array $v): string
	{
		$hit = '';
		foreach ($v as $x) {
			if (preg_match('/^[+-]?\d{1,3}[.,]\d{3}$/', $x) && !preg_match('/^[+-]?0/', $x)) { $hit = $hit ?: $x; continue; }
			if (preg_match('/^[+-]?\d+$/', $x)) continue;
			return '';
		}
		return $hit;
	}

	/** A column whose dates fit day/month and month/day: the first one that differs, '' when it is clear. */
	private static function ambiguousDate(array $v): string
	{
		$hit = '';
		foreach ($v as $x) {
			if (!preg_match('#^(\d{1,2})/(\d{1,2})/\d{4}\b#', $x, $m) || (int)$m[1] > 12 || (int)$m[2] > 12) return '';
			if ((int)$m[1] !== (int)$m[2]) $hit = $hit ?: $x;
		}
		return $hit;
	}

	// ------------------------------------------------------------------ tables and columns

	/** Base tables that may be imported into (no nuBuilder / nuBuilder Next system tables). */
	public static function tables(): array
	{
		$db = nu_db();
		$rows = match ($db->type) {
			'mysql'  => $db->all("SELECT TABLE_NAME AS n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME"),
			'sqlsrv' => $db->all("SELECT TABLE_NAME AS n FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME"),
			default  => $db->all("SELECT name AS n FROM sqlite_master WHERE type = 'table' ORDER BY name"),
		};
		return array_values(array_filter(array_map(static fn($r) => (string)$r['n'], $rows),
			static fn($t) => !str_starts_with(strtolower($t), 'zzzzsys_') && !str_starts_with($t, 'sqlite_') && preg_match('/^[A-Za-z0-9_]+$/', $t)));
	}

	/** May tables be imported into (Admin tools → Data import)? The admin right = every table; permission items of type "Data import" = their tables. */
	public static function canTables(): bool
	{
		return NuAdmin::can('import', 'change') || self::itemRules() !== [];
	}

	/** Every table (admin right "Data import" = change)? */
	public static function allTables(): bool
	{
		return NuAdmin::can('import', 'change');
	}

	/**
	 * Tables of the user's active permission items of type "Data import": table => ['add' => bool, 'update' => bool, 'items' => [idents]]
	 * – the union of all items. Not while acting as another user (the import page is refused then anyway).
	 */
	public static function itemRules(): array
	{
		static $memo = null;
		$u = NuAuth::user();
		$key = (string)($u['id'] ?? '');
		if ($memo !== null && $memo[0] === $key) return $memo[1];
		$out = [];
		if ($key !== '' && empty($u['globeadmin'])) {
			foreach (NuPermType::forUser($key, 'import') as [, $ident, $set]) {
				foreach ($set['tables'] as $t) {
					$r = $out[$t] ?? ['add' => false, 'update' => false, 'items' => []];
					$out[$t] = ['add' => $r['add'] || $set['add'], 'update' => $r['update'] || $set['update'], 'items' => array_values(array_unique([...$r['items'], $ident]))];
				}
			}
			ksort($out);
		}
		$memo = [$key, $out];
		return $out;
	}

	/** Tables this user may import into (all for the admin right, else those of the items that still exist). */
	public static function allowedTables(): array
	{
		if (self::allTables()) return self::tables();
		$rules = self::itemRules();
		return $rules ? array_values(array_intersect(self::tables(), array_keys($rules))) : [];
	}

	/** Modes of a table: insert / update / upsert, as the admin right or the items allow. */
	public static function modesFor(string $table): array
	{
		if (self::allTables()) return ['insert', 'update', 'upsert'];
		$r = self::itemRules()[$table] ?? null;
		if (!$r) return [];
		return array_keys(array_filter(['insert' => $r['add'], 'update' => $r['update'], 'upsert' => $r['add'] && $r['update']]));
	}

	/** May users be imported (users browse list → Import…)? Whoever may add users: the globeadmin, the access level or an admin role. */
	public static function canUsers(): bool
	{
		return !empty(NuAcl::rights(NuAcl::FORM_USER)['add']);
	}

	/** Targets of this user: the users first, then the tables. */
	public static function targets(): array
	{
		return array_merge(self::canUsers() ? [self::USERS] : [], self::allowedTables());
	}

	/**
	 * Columns of an importable table: name, type, kind (date/datetime/time/int/decimal/bool/text), length, flags.
	 * @return array<string, array>
	 */
	public static function columns(string $table): array
	{
		if ($table === self::USERS) {
			if (!self::canUsers()) throw new RuntimeException(t('imp_err_table'));
			return self::userColumns();
		}
		if (!in_array($table, self::allowedTables(), true)) throw new RuntimeException(t('imp_err_table'));
		$db = nu_db();
		if ($db->type === 'mysql') {
			$rows = $db->all('SELECT COLUMN_NAME AS n, COLUMN_TYPE AS t, DATA_TYPE AS dt, IS_NULLABLE AS nul, COLUMN_DEFAULT AS d, COLUMN_KEY AS k, EXTRA AS x,
				CHARACTER_MAXIMUM_LENGTH AS len FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION', [$table]);
		} elseif ($db->type === 'sqlsrv') {
			$rows = $db->all("SELECT c.COLUMN_NAME AS n, c.DATA_TYPE AS t, c.DATA_TYPE AS dt, c.IS_NULLABLE AS nul, c.COLUMN_DEFAULT AS d,
				CASE WHEN EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS tc JOIN INFORMATION_SCHEMA.KEY_COLUMN_USAGE ku ON ku.CONSTRAINT_NAME = tc.CONSTRAINT_NAME
					WHERE tc.CONSTRAINT_TYPE = 'PRIMARY KEY' AND tc.TABLE_NAME = c.TABLE_NAME AND ku.COLUMN_NAME = c.COLUMN_NAME) THEN 'PRI' ELSE '' END AS k,
				CASE WHEN COLUMNPROPERTY(OBJECT_ID(c.TABLE_SCHEMA + '.' + c.TABLE_NAME), c.COLUMN_NAME, 'IsIdentity') = 1 THEN 'auto_increment' ELSE '' END AS x,
				c.CHARACTER_MAXIMUM_LENGTH AS len FROM INFORMATION_SCHEMA.COLUMNS c WHERE c.TABLE_NAME = ? ORDER BY c.ORDINAL_POSITION", [$table]);
		} else {
			$rows = array_map(static fn($r) => ['n' => $r['name'], 't' => strtolower((string)$r['type']), 'dt' => strtolower(preg_replace('/\(.*/', '', (string)$r['type'])),
				'nul' => $r['notnull'] ? 'NO' : 'YES', 'd' => $r['dflt_value'], 'k' => $r['pk'] ? 'PRI' : '', 'x' => '', 'len' => null],
				$db->all('PRAGMA table_info("' . str_replace('"', '""', $table) . '")'));
		}
		$out = [];
		foreach ($rows as $r) {
			$name = (string)$r['n'];
			if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) continue;          // only plain names can be written safely
			if (preg_match('/\b(virtual|stored|persistent)\b/i', (string)$r['x'])) continue;      // worked out by the database
			$t = strtolower((string)$r['t']); $dt = strtolower((string)$r['dt']);
			$kind = match (true) {
				in_array($dt, ['datetime', 'datetime2', 'timestamp', 'smalldatetime', 'datetimeoffset'], true) => 'datetime',
				$dt === 'date' => 'date', $dt === 'time' => 'time',
				$dt === 'bit' || $t === 'tinyint(1)' || $dt === 'boolean' => 'bool',
				in_array($dt, ['int', 'integer', 'tinyint', 'smallint', 'mediumint', 'bigint', 'year'], true) => 'int',
				in_array($dt, ['decimal', 'numeric', 'float', 'double', 'real', 'money', 'smallmoney'], true) => 'decimal',
				default => 'text',
			};
			$pk = (string)$r['k'] === 'PRI';
			$auto = str_contains(strtolower((string)$r['x']), 'auto_increment');
			$hasDefault = $r['d'] !== null || str_contains(strtolower((string)$r['x']), 'default_generated');
			$len = $r['len'] !== null && (int)$r['len'] > 0 ? (int)$r['len'] : null;
			$out[$name] = ['name' => $name, 'type' => (string)$r['t'], 'kind' => $kind, 'len' => $len, 'pk' => $pk, 'auto' => $auto,
				'nullable' => (string)$r['nul'] === 'YES', 'default' => $hasDefault, 'required' => (string)$r['nul'] !== 'YES' && !$hasDefault && !$auto,
				'nuid' => $pk && !$auto && $kind === 'text' && ($len === null || $len >= 15)];
		}
		return $out;
	}

	// ------------------------------------------------------------------ conversion

	/** PHP date formats offered for date columns (code => example). */
	public static function dateFormats(): array
	{
		return [
			'Y-m-d' => '2026-12-25', 'd.m.Y' => '25.12.2026', 'd.m.y' => '25.12.26', 'd/m/Y' => '25/12/2026', 'm/d/Y' => '12/25/2026', 'd-m-Y' => '25-12-2026',
			'Y/m/d' => '2026/12/25', 'Y-m-d H:i:s' => '2026-12-25 14:30:00', 'Y-m-d H:i' => '2026-12-25 14:30', 'Y-m-d\TH:i:s' => '2026-12-25T14:30:00',
			'd.m.Y H:i:s' => '25.12.2026 14:30:00', 'd.m.Y H:i' => '25.12.2026 14:30', 'd/m/Y H:i' => '25/12/2026 14:30', 'm/d/Y H:i:s' => '12/25/2026 14:30:00',
			'm/d/Y g:i A' => '12/25/2026 2:30 PM', 'H:i:s' => '14:30:00', 'H:i' => '14:30',
			'Y-m-d H:i:s.u' => '2026-12-25 14:30:00.123456', 'timestamp' => '1798201800', 'excel' => '46381',
		];
	}

	public static function parseDate(string $v, string $fmt): ?DateTimeImmutable
	{
		$v = trim($v);
		if ($v === '') return null;
		if ($fmt === 'timestamp') return preg_match('/^-?\d{1,11}$/', $v) ? (new DateTimeImmutable('@' . $v))->setTimezone(new DateTimeZone(date_default_timezone_get())) : null;
		if ($fmt === 'excel') {                                   // Excel serial number (1900 system), with fraction = time
			if (!preg_match('/^\d{1,6}([.,]\d+)?$/', $v)) return null;
			$f = (float)str_replace(',', '.', $v);
			return (new DateTimeImmutable('1899-12-30 00:00:00'))->modify('+' . (int)floor($f) . ' days')->modify('+' . (int)round(($f - floor($f)) * 86400) . ' seconds');
		}
		$d = DateTimeImmutable::createFromFormat('!' . $fmt, $v);
		$e = DateTimeImmutable::getLastErrors();
		if (!$d || ($e && ($e['warning_count'] || $e['error_count']))) return null;   // strict: 31.02. or 13/25 fail
		return $d;
	}

	/**
	 * Format that reads the most samples (at least 80 %, so one wrong value does not hide the format; '' if none).
	 * Ambiguous d/m vs m/d: the order of dateFormats() decides – European first.
	 */
	public static function detectDateFormat(array $samples): string
	{
		if (!$samples) return '';
		$best = ''; $bestHits = 0;
		foreach (array_keys(self::dateFormats()) as $fmt) {
			if ($fmt === 'timestamp' || $fmt === 'excel') continue;          // plain numbers are not guessed as dates
			$hits = 0;
			foreach ($samples as $s) if (self::parseDate($s, $fmt) !== null) $hits++;
			if ($hits > $bestHits) { $best = $fmt; $bestHits = $hits; }
			if ($hits === count($samples)) break;
		}
		return $bestHits >= max(1, (int)ceil(count($samples) * 0.8)) ? $best : '';
	}

	/** Decimal separator used by the numbers of the file ('.' or ','), from values like 1'234.50 / 1.234,50 / 12,5. */
	public static function detectDecimal(array $values): string
	{
		$comma = $dot = 0;
		foreach ($values as $v) {
			$v = str_replace(["\u{00A0}", "\u{202F}", ' ', "'", '’'], '', trim((string)$v));
			if (!preg_match('/^[+-]?[\d.,]+$/', $v) || !preg_match('/\d/', $v)) continue;
			if (preg_match('/^[+-]?\d{1,3}(\.\d{3})+,\d+$|^[+-]?\d+,\d{1,2}$/', $v)) $comma++;        // 1.234,50 or 12,5
			elseif (preg_match('/^[+-]?\d{1,3}(,\d{3})+\.\d+$|^[+-]?\d+\.\d{1,2}$/', $v)) $dot++;    // 1,234.50 or 12.5
		}
		return $comma > $dot ? ',' : '.';
	}

	/**
	 * Decimal number in a canonical form ("1234.5") or null. Thousands separators are only accepted in groups of three,
	 * so "12'500,50" read with "." is an error instead of 1250050.
	 */
	private static function number(string $v, string $dec): ?string
	{
		$v = str_replace(["\u{00A0}", "\u{202F}", "\u{2009}", ' ', '’'], "'", trim($v));      // 1'234.50, 1 234,50: one kind of group sign
		$v = (string)preg_replace("/^([+-])'/", '$1', $v);
		if (str_contains($v, "'")) {
			if (!preg_match("/^[+-]?\(?\d{1,3}('\d{3})+(" . preg_quote($dec, '/') . '\d+)?\)?$/', $v)) return null;
			$v = str_replace("'", '', $v);
		}
		$thou = $dec === ',' ? '.' : ',';
		if (str_contains($v, $thou)) {
			if (!preg_match('/^[+-]?\(?\d{1,3}(' . preg_quote($thou, '/') . '\d{3})+(' . preg_quote($dec, '/') . '\d+)?\)?$/', $v)) return null;
			$v = str_replace($thou, '', $v);
		}
		if ($dec === ',') $v = str_replace(',', '.', $v);
		if (preg_match('/^\((.+)\)$/', $v, $m)) $v = '-' . $m[1];        // (123.45) accounting style
		return preg_match('/^[+-]?(\d+(\.\d*)?|\.\d+)([eE][+-]?\d+)?$/', $v) ? $v : null;
	}

	/** Smallest / largest whole number per type of column. */
	private const INT_MAX = ['tinyint' => ['128', '127', '255'], 'smallint' => ['32768', '32767', '65535'], 'mediumint' => ['8388608', '8388607', '16777215'],
		'int' => ['2147483648', '2147483647', '4294967295'], 'integer' => ['2147483648', '2147483647', '4294967295'], 'bigint' => ['9223372036854775808', '9223372036854775807', '18446744073709551615']];

	/** A whole number as PHP integer, or as text when it is larger than that; null: outside what the column takes (some servers store the nearest value without a word). */
	private static function whole(string $n, string $type): int|string|null
	{
		$neg = $n[0] === '-';
		$d = ltrim((string)preg_replace('/\..*$/', '', ltrim($n, '+-')), '0');
		if ($d === '') return 0;
		$kind = (string)preg_replace('/[^a-z].*$/', '', strtolower($type));
		$lite = nu_db()->type === 'sqlite';
		if ($lite) $kind = 'bigint';                                 // every whole number there; a larger one would become a rounded one
		$uns = (!$lite && str_contains(strtolower($type), 'unsigned')) || ($kind === 'tinyint' && nu_db()->type === 'sqlsrv');
		if (isset(self::INT_MAX[$kind])) {
			if ($neg && $uns) return null;
			$max = self::INT_MAX[$kind][$neg ? 0 : ($uns ? 2 : 1)];
			if (strlen($d) > strlen($max) || (strlen($d) === strlen($max) && strcmp($d, $max) > 0)) return null;
		}
		$t = ($neg ? '-' : '') . $d;
		return (string)(int)$t === $t ? (int)$t : $t;
	}

	/** convert(): leave the column out of the INSERT so that the database default applies. */
	public const SKIP = "\0skip";

	/**
	 * One CSV value → database value for a column. @return array{0: mixed, 1: ?string} value (or SKIP), error
	 */
	public static function convert(string $v, array $col, array $opt, string $fmt = ''): array
	{
		if ($v === self::NO_RESULT) return [null, t('imp_err_formula')];
		if (!empty($opt['profile'])) {                                          // made for re-import: nothing was lost, nothing is trimmed (NuDataExport::exact)
			if ($v === '') return $col['nullable'] ? [null, null] : ($col['kind'] === 'text' ? ['', null] : [self::SKIP, null]);
			if ($col['kind'] === 'text') $v = self::plain($v);
			if ($v === '') return ['', null];
			if (in_array($col['kind'], ['date', 'datetime', 'time'], true) && self::isoDate($v, $col['kind'])) return [$v, null];
			$fmt = '';                                                          // every value shows by itself what it is
		} elseif (($opt['nulltext'] ?? '') !== '' && trim($v) === $opt['nulltext']) {
			if ($col['nullable']) return [null, null];
			return $col['default'] || $col['auto'] ? [self::SKIP, null] : [null, t('imp_err_required')];
		}
		if ($opt['trim'] && empty($opt['profile'])) $v = trim($v);
		if ($v === '') {
			if ($opt['empty'] !== 'keep' && $col['nullable']) return [null, null];
			if ($col['kind'] === 'text' && $opt['empty'] === 'keep') return ['', null];
			if ($col['nullable']) return [null, null];
			if ($col['default'] || $col['auto']) return [self::SKIP, null];  // the database fills it
			return [null, t('imp_err_required')];
		}
		switch ($col['kind']) {
			case 'date': case 'datetime': case 'time':
				$d = self::parseDate($v, $fmt !== '' ? $fmt : (self::detectDateFormat([$v]) ?: 'Y-m-d'));
				if (!$d) return [null, t('imp_err_date', $fmt !== '' ? $fmt : '?')];
				$f = ['date' => 'Y-m-d', 'datetime' => 'Y-m-d H:i:s', 'time' => 'H:i:s'][$col['kind']];
				return [$d->format($col['kind'] !== 'date' && $d->format('u') !== '000000' ? $f . '.u' : $f), null];
			case 'bool':
				$l = mb_strtolower($v);
				if (in_array($l, ['1', 'true', 'yes', 'y', 'ja', 'j', 'x', 'on', 'wahr', 'oui', 'si', 'sì'], true)) return [1, null];
				if (in_array($l, ['0', 'false', 'no', 'n', 'nein', 'off', 'falsch', 'non', '-'], true)) return [0, null];
				return [null, t('imp_err_bool')];
			case 'int':
				$n = self::number($v, in_array($fmt, ['.', ','], true) ? $fmt : $opt['decimal']);
				if ($n === null || !preg_match('/^[+-]?\d+(\.0*)?$/', $n)) return [null, t('imp_err_int')];
				$n = self::whole($n, (string)($col['type'] ?? ''));
				return $n === null ? [null, t('imp_err_range')] : [$n, null];
			case 'decimal':
				$n = self::number($v, in_array($fmt, ['.', ','], true) ? $fmt : $opt['decimal']);
				return $n === null ? [null, t('imp_err_number')] : [$n, null];
			default:
				if ($col['len'] !== null && mb_strlen($v) > $col['len']) return [null, t('imp_err_long', mb_strlen($v), $col['len'])];
				return [$v, null];
		}
	}

	/** A text of a file made for re-import as it was: the sign that keeps Excel from running it, and the sign for an empty text, taken out. */
	private static function plain(string $v): string
	{
		if ($v[0] === "'") return substr($v, 1);
		return preg_match('/^\\\\+E$/', $v) ? substr($v, 1, -1) . (strlen($v) > 2 ? 'E' : '') : $v;
	}

	/** A date or time as the database itself writes it, with its fractions of a second: taken as it is. */
	private static function isoDate(string $v, string $kind): bool
	{
		if ($kind === 'time') return (bool)preg_match('/^-?\d{1,3}:[0-5]\d(:[0-5]\d(\.\d{1,7})?)?$/', $v);
		if (!preg_match('/^(\d{4})-(\d\d)-(\d\d)( ([01]\d|2[0-3]):[0-5]\d(:[0-5]\d(\.\d{1,7})?)?)?$/', $v, $m)) return false;
		return checkdate((int)$m[2], (int)$m[3], (int)$m[1]) && ($kind !== 'date' || empty($m[4]) || (bool)preg_match('/^ 00:00(:00(\.0+)?)?$/', $m[4]));
	}

	/** Import options from a request. keys: the columns that find an existing record, together. */
	public static function options(array $in): array
	{
		$mode = (string)($in['mode'] ?? 'insert');
		if ((string)($in['profile'] ?? '0') === '1') $in = ['decimal' => '.', 'trim' => '0', 'nulltext' => '', 'empty' => 'null'] + $in;      // fixed by the file
		return [
			'mode' => in_array($mode, ['insert', 'update', 'upsert'], true) ? $mode : 'insert',
			'keys' => array_values(array_unique(array_filter(array_map('trim', explode(',', nu_scalar($in['key'] ?? ''))), static fn($k) => $k !== ''))),
			'profile' => (string)($in['profile'] ?? '0') === '1', 'nulltext' => mb_substr(trim(nu_scalar($in['nulltext'] ?? '')), 0, 20), 'decimal' => (string)($in['decimal'] ?? '.') === ',' ? ',' : '.',
			'empty' => in_array($in['empty'] ?? '', ['keep', 'leave'], true) ? (string)$in['empty'] : 'null', 'trim' => (string)($in['trim'] ?? '1') !== '0',
			'audit' => (string)($in['audit'] ?? '1') !== '0', 'welcome' => (string)($in['welcome'] ?? '0') === '1', 'on_error' => (string)($in['on_error'] ?? 'stop') === 'skip' ? 'skip' : 'stop',
		];
	}

	/** Validated mapping: column => ['src' => csv|const|nuid, 'idx' => int, 'value' => string, 'fmt' => string]. */
	public static function mapping(array $in, array $cols, int $width): array
	{
		$map = [];
		foreach ($in as $col => $m) {
			if (!isset($cols[$col]) || !is_array($m)) continue;
			$src = (string)($m['src'] ?? '');
			$fmt = (string)($m['fmt'] ?? '');
			$known = in_array($cols[$col]['kind'], ['int', 'decimal'], true) ? ['.' => 1, ',' => 1] : self::dateFormats();
			if ($fmt !== '' && !isset($known[$fmt])) $fmt = '';
			if ($src === 'csv' && ctype_digit((string)($m['idx'] ?? '')) && (int)$m['idx'] < $width) $map[$col] = ['src' => 'csv', 'idx' => (int)$m['idx'], 'fmt' => $fmt];
			elseif ($src === 'const') $map[$col] = ['src' => 'const', 'value' => (string)($m['value'] ?? ''), 'fmt' => $fmt];
			elseif ($src === 'nuid' && $cols[$col]['nuid']) $map[$col] = ['src' => 'nuid'];
		}
		return $map;
	}

	/** Converted values of the first rows for the mapping preview: [column => [[value, error], …]]. */
	public static function sample(array $read, array $cols, array $map, array $opt, int $limit = 4): array
	{
		$out = []; $n = 0; $first = true;
		foreach (self::rows($read) as [$line, $r]) {
			if ($first && $read['header']) { $first = false; continue; }
			$first = false;
			foreach ($map as $col => $m) {
				if ($m['src'] === 'nuid') { $out[$col][] = ['nuID()', null]; continue; }
				[$v, $e] = self::convert($m['src'] === 'csv' ? ($r[$m['idx']] ?? '') : $m['value'], $cols[$col], $opt, $m['fmt'] ?? '');
				if (!empty($cols[$col]['secret']) && $v !== null && $v !== self::SKIP) $v = '••••••';   // passwords never shown
				$out[$col][] = [$v === self::SKIP ? '(default)' : ($v === null ? 'NULL' : (string)$v), $e];
			}
			if (++$n >= $limit) break;
		}
		return $out;
	}

	// ------------------------------------------------------------------ import

	/**
	 * Runs the import. $dryRun: everything happens inside a transaction that is rolled back at the end.
	 * @return array{inserted: int, updated: int, unchanged: int, failed: int, rows: int, errors: array, rolled_back: bool, skipped?: int, skipped_logins?: array, welcome?: int, welcome_failed?: int, random?: int}
	 */
	public static function run(string $table, array $read, array $mapIn, array $opt, bool $dryRun): array
	{
		if ($table === self::USERS) {
			if (!self::canUsers()) throw new RuntimeException(t('imp_err_table'));
			return self::runUsers($read, $mapIn, $opt, $dryRun);
		}
		$cols = self::columns($table);
		if (!in_array($opt['mode'], self::modesFor($table), true)) throw new RuntimeException(t('imp_err_mode'));   // permission items: add / update
		$prev = self::preview($read);
		$map = self::mapping($mapIn, $cols, count($prev['headers']));
		if (!$map) throw new RuntimeException(t('imp_err_nomap'));
		$keyCols = $opt['mode'] === 'insert' ? [] : $opt['keys'];
		if ($opt['mode'] !== 'insert' && !$keyCols) throw new RuntimeException(t('imp_err_key'));
		foreach ($keyCols as $k) if (!isset($cols[$k]) || !isset($map[$k]) || $map[$k]['src'] === 'nuid') throw new RuntimeException(t('imp_err_key'));
		foreach ($cols as $c) {
			if ($opt['mode'] !== 'update' && $c['required'] && !isset($map[$c['name']])) throw new RuntimeException(t('imp_err_unmapped', $c['name']));
		}

		$db = nu_db();
		$u = NuAuth::user();
		$who = $u['globeadmin'] ? 'globeadmin' : (string)$u['login'];
		$now = date('Y-m-d H:i:s');
		$audit = static function (array $row, bool $insert) use ($cols, $opt, $who, $now): array {
			if (!$opt['audit']) return $row;
			$set = $insert ? ['created_at' => $now, 'created_by' => $who, 'nu_created_date' => $now, 'nu_created_by' => $who]
				: ['updated_at' => $now, 'updated_by' => $who, 'nu_updated_date' => $now, 'nu_updated_by' => $who];
			foreach ($set as $c => $v) if (isset($cols[$c]) && !array_key_exists($c, $row)) $row[$c] = $v;
			return $row;
		};

		// nuBuilder's <table>_nulog: added on insert, edited after a changing update; a mapped value for it is ignored
		$nlCol = isset($cols[$table . '_nulog']) ? $table . '_nulog' : null;
		$nulog = static function (array $row) use ($nlCol): array {
			if ($nlCol !== null) $row[$nlCol] = NuRecord::nulogAdded();
			return $row;
		};
		$res = ['inserted' => 0, 'updated' => 0, 'unchanged' => 0, 'failed' => 0, 'rows' => 0, 'errors' => [], 'rolled_back' => false];
		$addError = static function (int $line, string $col, string $value, string $msg) use (&$res): void {
			if (count($res['errors']) < self::MAX_ERRORS) $res['errors'][] = ['line' => $line, 'column' => $col, 'value' => mb_strimwidth($value, 0, 80, '…'), 'message' => $msg];
		};
		$keys = [];                                                  // keys already seen in this file (update / upsert): as written, and as the record found has them
		// decimals: 1.5 and 1.50 are the same key
		$keyText = static fn(array $row): string => implode("\x1f", array_map(static function ($k) use ($row, $cols) {
			$x = (string)($row[$k] ?? '');
			return $cols[$k]['kind'] === 'decimal' && str_contains($x, '.') ? rtrim(rtrim($x, '0'), '.') : $x;
		}, $keyCols));
		$keyShown = static fn(array $row): string => implode(' / ', array_map(static fn($k) => (string)($row[$k] ?? ''), $keyCols));

		// audit trail: one change for the whole import, rows of a dry run or a rolled back import go with the transaction
		$pks = array_keys(array_filter($cols, static fn($c) => $c['pk']));
		$pkCol = $pks[0] ?? null;
		$one = count($pks) === 1;                                    // a key of one column: what the audit trail and webhooks name a record by
		$auditOn = !$dryRun && NuAudit::on() && NuAudit::audited($table);
		$actx = ['source' => 'import'];
		$auditInsert = static function (array $row) use ($auditOn, $pkCol, $pks, $one, $cols, $db, $table, $actx): void {
			if (!$auditOn || $pkCol === null) return;
			if (!$one) { NuAudit::record('insert', $table, implode(',', array_map(static fn($c) => (string)($row[$c] ?? ''), $pks)), [], $row, $actx); return; }
			NuAudit::record('insert', $table, (string)($row[$pkCol] ?? ($cols[$pkCol]['auto'] ? $db->lastInsertId() : '')), [], $row, $actx);
		};
		if ($auditOn) NuAudit::begin();
		// webhooks: forms on this table with a webhook – one call per imported / changed row, queued with the row's savepoint
		$whForms = !$dryRun ? NuWebhook::formsOfTable($table) : [];
		$whKey = $pkCol ?? ($keyCols[0] ?? '');
		$webhook = static function (string $event, string $k, array $before = [], ?array $now = null) use ($whForms, $db, $table, $whKey): void {
			if (!$whForms || $whKey === '' || $k === '') return;
			$now ??= (array)$db->one('SELECT * FROM ' . NuDB::ident($table) . ' WHERE ' . NuDB::ident($whKey) . ' = ?', [$k]);
			foreach ($whForms as $f) NuWebhook::queue($f['id'], $f['code'], $table, $event, $k, $now, $before, 'import');
		};
		$whInsert = static function (array $ins, string $k) use ($webhook, $whForms, $pks, $one, $db, $table): void {
			if ($one || !$pks || !$whForms || array_diff($pks, array_keys($ins))) { $webhook('insert', $k); return; }
			[$w, $p] = self::whereKeys($pks, $ins);
			$webhook('insert', implode(',', array_map('strval', $p)), [], (array)$db->one('SELECT * FROM ' . $db->quoteName($table) . ' WHERE ' . $w, $p));
		};
		$insKey = static fn(array $ins): string => $whKey !== '' ? (string)($ins[$whKey] ?? ($pkCol !== null && $cols[$pkCol]['auto'] ? $db->lastInsertId() : '')) : '';

		$pdo = $db->pdo();
		$pdo->beginTransaction();
		try {
			$first = true;
			foreach (self::rows($read) as [$line, $r]) {
				if ($first && $read['header']) { $first = false; continue; }
				$first = false;
				$res['rows']++;
				$row = []; $bad = false; $keep = []; $k = '';
				foreach ($map as $col => $m) {
					if ($m['src'] === 'nuid') { $row[$col] = nu_new_key($cols[$col] ?? null); continue; }   // UUID for a 36-character key
					$raw = $m['src'] === 'csv' ? ($r[$m['idx']] ?? '') : $m['value'];
					// not in the file (the line ends before this column), or empty and "leave": an existing record keeps its value
					$leave = $opt['mode'] !== 'insert' && !in_array($col, $keyCols, true) && $m['src'] === 'csv'
						&& (!array_key_exists($m['idx'], $r) || ($opt['empty'] === 'leave' && !$opt['profile'] && trim($raw) === ''));
					[$v, $e] = self::convert($raw, $cols[$col], $opt, $m['fmt'] ?? '');
					if ($leave) { $keep[$col] = [$v, $e]; continue; }
					if ($e !== null) { $addError($line, $col, $raw === self::NO_RESULT ? '= ?' : $raw, $e); $bad = true; continue; }
					if ($v !== self::SKIP) $row[$col] = $v;
				}
				if (!$bad && $opt['mode'] !== 'insert') {
					$k = $keyText($row);
					$empty = array_filter($keyCols, static fn($c) => (string)($row[$c] ?? '') === '');
					if ($empty) { $addError($line, (string)reset($empty), '', t('imp_err_keyempty')); $bad = true; }
					elseif (isset($keys[$k])) { $addError($line, implode(', ', $keyCols), $keyShown($row), t('imp_err_dupkey', $keys[$k])); $bad = true; }
					else $keys[$k] = $line;
				}
				if ($bad) {
					$res['failed']++;
					if ($opt['on_error'] === 'stop' && !$dryRun && count($res['errors'])) break;
					continue;
				}
				try {
					$pdo->exec($db->savepointSql('nu_row'));   // one failed row does not spoil the others
					if ($opt['mode'] === 'insert') {
						$db->insert($table, $ins = $nulog($audit($row, true)));
						$insId = $insKey($ins);
						$auditInsert($ins);
						$whInsert($ins, $insId);
						$res['inserted']++;
					} else {
						// the record itself is looked up: exactly one, or the line is refused – never several changed at once
						[$where, $wp] = self::whereKeys($keyCols, $row);
						$found = $db->all($db->firstRows('SELECT * FROM ' . $db->quoteName($table) . ' WHERE ' . $where, 2), $wp);
						$before = $found[0] ?? null;
						if (count($found) > 1) {
							$addError($line, implode(', ', $keyCols), $keyShown($row), t('imp_err_ambiguous'));
							$res['failed']++;
						} elseif ($before !== null && ($seen = $keys[$keyText($before)] ?? $line) !== $line) {      // the database takes ABC and abc for the same key
							$addError($line, implode(', ', $keyCols), $keyShown($row), t('imp_err_dupkey', $seen));
							$res['failed']++;
						} elseif ($before !== null) {
							$keys[$keyText($before)] = $line;
							$set = array_diff_key($row, array_flip($keyCols));
							if ($nlCol !== null) unset($set[$nlCol]);
							$upd = $set ? $audit($set, false) : [];
							$target = $pks ? self::whereKeys($pks, $before) : [$where, $wp];
							$write = static fn(array $x): int => $x ? $db->run('UPDATE ' . $db->quoteName($table) . ' SET ' . implode(', ', array_map(static fn($c) => $db->quoteName((string)$c) . ' = ?', array_keys($x)))
								. ' WHERE ' . $target[0], [...array_values($x), ...$target[1]])->rowCount() : 0;
							$n = $write($upd);
							// MySQL counts the rows that really changed, the others every row found
							if ($n && $db->type !== 'mysql' && $before === $db->one('SELECT * FROM ' . $db->quoteName($table) . ' WHERE ' . $target[0], $target[1])) $n = 0;
							$rid = $pks ? implode(',', array_map(static fn($c) => (string)$before[$c], $pks)) : $k;
							if ($n && $auditOn) NuAudit::record('update', $table, $rid, $before, $upd, $actx);
							if ($n && $whForms) $webhook('update', $rid, (array)$before, $one ? null : (array)$db->one('SELECT * FROM ' . $db->quoteName($table) . ' WHERE ' . $target[0], $target[1]));
							if ($n && $nlCol !== null) $write([$nlCol => NuRecord::nulogEdited($before[$nlCol] ?? null)]);     // nuBuilder's _nulog: only when something changed
							$n ? $res['updated']++ : $res['unchanged']++;
						} elseif ($opt['mode'] === 'upsert') {
							foreach ($keep as $col => [$v, $e]) {                     // a new record: what is missing is empty, as when adding
								if ($e !== null) { $addError($line, $col, '', $e); $bad = true; } elseif ($v !== self::SKIP) $row[$col] = $v;
							}
							if ($bad) $res['failed']++;
							else {
								$db->insert($table, $ins = $nulog($audit($row, true)));
								$insId = $insKey($ins);
								$auditInsert($ins);
								$whInsert($ins, $insId);
								$res['inserted']++;
							}
						} else {
							$addError($line, implode(', ', $keyCols), $keyShown($row), t('imp_err_notfound'));
							$res['failed']++;
						}
					}
					if ($db->type !== 'sqlsrv') $pdo->exec('RELEASE SAVEPOINT nu_row');
					if ($res['failed'] && $opt['on_error'] === 'stop' && !$dryRun) break;
				} catch (PDOException $e) {
					$pdo->exec($db->rollbackToSql('nu_row'));
					$addError($line, '', '', self::dbMessage($e));
					$res['failed']++;
					if ($opt['on_error'] === 'stop' && !$dryRun) break;
				}
			}
			if ($dryRun || ($opt['on_error'] === 'stop' && $res['failed'])) {
				$pdo->rollBack();
				$res['rolled_back'] = !$dryRun;
				if (!$dryRun) $res['inserted'] = $res['updated'] = $res['unchanged'] = 0;   // nothing stayed in the table
			} else {
				$pdo->commit();
			}
		} catch (Throwable $e) {
			if ($pdo->inTransaction()) $pdo->rollBack();
			throw $e;
		} finally {
			if ($auditOn) NuAudit::end();
			NuBrowse::forgetValues();
		}
		return $res;
	}

	/** @param list<string> $cols @return array{0: string, 1: list<mixed>} a = ? AND b = ?, the values */
	private static function whereKeys(array $cols, array $row): array
	{
		return [implode(' AND ', array_map(static fn($c) => nu_db()->quoteName($c) . ' = ?', $cols)), array_map(static fn($c) => $row[$c], $cols)];
	}

	// ------------------------------------------------------------------ users

	/** Access levels a user may be given here: code => id (restricted: no admin-equivalent levels, as in the user form). */
	public static function userLevels(): array
	{
		$out = [];
		foreach (NuAcl::levels() as $a) {
			$id = (string)$a['zzzzsys_access_id'];
			if (NuSecurity::restricted() && NuSecurity::adminRightsOf($id)) continue;
			if (!NuSecurity::mayAssign($id)) continue;
			$out[(string)($a['sal_code'] ?: $id)] = $id;
		}
		return $out;
	}

	/** The columns of the user import: fields of the user form, the access level by code and the password. */
	private static function userColumns(): array
	{
		$labels = self::userLabels();
		$col = static fn(string $name, string $type, int $len, bool $req = false, string $kind = 'text', array $extra = []) => $extra + ['label' => $labels[$name] ?? '', 'name' => $name, 'type' => $type,
			'kind' => $kind, 'len' => $len ?: null, 'pk' => false, 'auto' => false, 'nullable' => !$req, 'default' => false, 'required' => $req, 'nuid' => false];
		$out = [];
		$out['sus_login_name'] = $col('sus_login_name', t('user_login_name'), 50, true);
		$out['sus_name']       = $col('sus_name', t('user_display_name') . ' · ' . t('imp_u_name_hint'), 50);
		foreach (['sus_first_name' => [30, 'user_first_name'], 'sus_last_name' => [30, 'user_last_name'], 'sus_email' => [255, 'user_email'],
			'sus_code' => [50, 'user_code'], 'sus_position' => [50, 'user_position'], 'sus_department' => [50, 'user_department'], 'sus_team' => [50, 'user_team'],
			'sus_additional1' => [100, 'user_additional1'], 'sus_additional2' => [100, 'user_additional2']] as $n => [$len, $label])
			// a renamed field (nu_user_label) still maps files with the built-in title
			$out[$n] = $col($n, t($label), $len, false, 'text', nu_user_label($label) !== '' ? ['alias' => nu_text($label)] : []);
		$out['access_level']   = $col('access_level', t('imp_u_access'), 0, true, 'text', ['choices' => array_keys(self::userLevels())]);
		$out['sus_language']   = $col('sus_language', t('user_language') . ' · ' . t('imp_u_lang_hint'), 0);
		$out['sus_expires_on'] = $col('sus_expires_on', t('user_expires'), 0, false, 'date');
		$out['password']       = $col('password', t('imp_u_password'), 72, false, 'text', ['secret' => true]);
		foreach (NuUserFields::editable('import') as $code => $f) {    // custom user fields: uf_<code>
			$max = NuUserFields::TYPES[(string)$f['type']][2];
			$out['uf_' . $code] = $col('uf_' . $code, NuUserFields::label($f), $max, (string)$f['required'] === '1', (string)$f['type'] === 'date' ? 'date' : 'text');
		}
		return $out;
	}

	/** Short column titles of the user import (template header row, and matched by "Map automatically"). */
	public static function userLabels(): array
	{
		return ['sus_login_name' => t('user_login_name'), 'sus_name' => t('user_display_name'), 'sus_first_name' => t('user_first_name'),
			'sus_last_name' => t('user_last_name'), 'sus_email' => t('user_email'), 'access_level' => t('access_level'), 'sus_code' => t('user_code'),
			'sus_position' => t('user_position'), 'sus_department' => t('user_department'), 'sus_team' => t('user_team'), 'sus_additional1' => t('user_additional1'),
			'sus_additional2' => t('user_additional2'), 'sus_language' => t('user_language'), 'sus_expires_on' => t('user_expires'), 'password' => t('login_password')]
			+ array_combine(array_map(static fn($c) => 'uf_' . $c, array_keys(NuUserFields::editable('import'))), array_map([NuUserFields::class, 'label'], NuUserFields::editable('import')));
	}

	/** CSV template of the user import: header row only, separator $nuConfigCSVSeparator (default ;), UTF-8 with BOM for Excel. */
	public static function userTemplate(): string
	{
		$sep = (string)(nu_cfg('nuConfigCSVSeparator') ?: ';');
		if (!in_array($sep, [';', ',', "\t", '|'], true)) $sep = ';';
		$q = static fn(string $v) => preg_match('/["\r\n' . preg_quote($sep, '/') . ']/', $v) ? '"' . str_replace('"', '""', $v) . '"' : $v;
		return "\xEF\xBB\xBF" . implode($sep, array_map($q, array_values(self::userLabels()))) . "\r\n";
	}

	/** Text of readme.txt in the template ZIP of the user import: every column – required or not, what to enter – in the UI language. */
	public static function userReadme(string $csvName): string
	{
		$sep = (string)(nu_cfg('nuConfigCSVSeparator') ?: ';');
		if (!in_array($sep, [';', ',', "\t", '|'], true)) $sep = ';';
		$cols = self::userColumns();
		$labels = self::userLabels();
		$wrap = static fn(string $t, string $ind = '') => $ind . str_replace("\n", "\n" . $ind, wordwrap($t, 100 - mb_strlen($ind), "\n", true));
		$title = t('imp_rm_title');
		$out = [$title, str_repeat('=', mb_strlen($title)), '', $wrap(t('imp_rm_intro', $csvName, nu_app_title())), '',
			$wrap(t('imp_rm_format', $sep === "\t" ? 'Tab' : $sep)), '', t('imp_rm_columns'), str_repeat('-', mb_strlen(t('imp_rm_columns'))), ''];
		$levels = array_keys(self::userLevels());
		$langs = implode(', ', NuLanguages::installed());
		$ufs = NuUserFields::editable('import');
		foreach ($labels as $name => $label) {
			if (!isset($cols[$name])) continue;
			$c = $cols[$name];
			$req = $c['required'] || $name === 'sus_name';                  // sus_name: or first / last name (explained in its text)
			$txt = match ($name) {
				'sus_login_name' => t('imp_rm_c_login'),
				'sus_name'       => t('imp_rm_c_name'),
				'sus_email'      => t('imp_rm_c_email'),
				'sus_code'       => t(NuAuth::codeUnique() ? 'imp_rm_c_code' : 'imp_rm_c_code_free'),
				'access_level'   => t('imp_rm_c_access', $levels ? implode(', ', $levels) : '–'),
				'sus_language'   => t('imp_rm_c_lang', $langs),
				'sus_expires_on' => t('imp_rm_c_expires'),
				'password'       => t('imp_rm_c_password', NuPwPolicy::minLength(), '"' . t('imp_u_welcome') . '"'),
				default          => str_starts_with($name, 'uf_') ? '' : t('imp_rm_c_text'),
			};
			if (str_starts_with($name, 'uf_') && isset($ufs[substr($name, 3)])) {
				$f = $ufs[substr($name, 3)];
				$type = (string)$f['type'];
				$txt = t('imp_rm_c_uf', t('uf_type_' . $type));
				if ($type === 'date') $txt .= ' ' . t('imp_rm_date');
				if ($type === 'select' && !NuUserFields::isSql((string)$f['options'])) {
					try { $o = array_keys(NuUserFields::options($f)); } catch (Throwable) { $o = []; }
					if ($o) $txt .= ' ' . t('imp_rm_choices', implode(', ', array_map('strval', $o)));
				}
				if ((string)$f['is_unique'] === '1') $txt .= ' ' . t('imp_rm_unique');
				if (NuUserFields::hint($f) !== '') $txt .= ' ' . NuUserFields::hint($f);
			}
			if (!empty($c['len']) && !in_array($name, ['password'], true) && (!str_starts_with($name, 'uf_') || !in_array((string)($ufs[substr($name, 3)]['type'] ?? ''), ['date', 'yesno', 'select'], true)))
				$txt .= ' ' . t('imp_rm_maxlen', (int)$c['len']);
			$out[] = '* ' . $label . ' (' . t($req ? 'imp_rm_required' : 'imp_rm_optional') . ')';
			$out[] = $wrap($txt, '  ');
			$out[] = '';
		}
		$out[] = t('imp_rm_tips');
		$out[] = str_repeat('-', mb_strlen(t('imp_rm_tips')));
		$out[] = '';
		$out[] = '* ' . ltrim($wrap(t('imp_rm_tip_check', '"' . t('imp_check') . '"', '"' . t('imp_import') . '"'), '  '));
		$out[] = '* ' . ltrim($wrap(t('imp_rm_tip_delete'), '  '));
		return "\xEF\xBB\xBF" . implode("\r\n", $out) . "\r\n";
	}

	/** The template download: a ZIP with the CSV and readme.txt; null without ZipArchive (then the CSV alone). */
	public static function userTemplateZip(): ?string
	{
		if (!class_exists('ZipArchive')) return null;
		$tmp = tempnam(sys_get_temp_dir(), 'nuimp');
		if ($tmp === false) return null;
		try {
			$z = new ZipArchive();
			if ($z->open($tmp, ZipArchive::OVERWRITE) !== true) return null;
			$z->addFromString('users-import-template.csv', self::userTemplate());
			$z->addFromString('readme.txt', self::userReadme('users-import-template.csv'));
			$z->close();
			$data = file_get_contents($tmp);
			return $data === false ? null : $data;
		} finally {
			@unlink($tmp);
		}
	}

	/** Language of a CSV value: [nuBuilder name, variant] – "de", "de-CH", "German", "Deutsch", "English (US)" …; null = unknown. */
	public static function userLanguage(string $v): ?array
	{
		$l = mb_strtolower(str_replace('_', '-', trim($v)));
		foreach (NU_LANG_VARIANTS as $vc => [$base, $vName]) {
			if ($l === strtolower($vc) || $l === mb_strtolower($vName)) return [NU_LANGS[$base][1], $vc];
		}
		foreach (NU_LANGS as $code => [$own, $db]) {
			if ($l === $code || $l === strtolower($db) || $l === mb_strtolower($own)) return [$db, ''];
		}
		return null;
	}

	/**
	 * User import: only new logins (existing ones are skipped and listed), the checks of the user form, passwords hashed with "change at
	 * next login"; rows without password get a random one and – option "welcome" – the welcome e-mail with the link to set one.
	 * Steps (code review L4): the mapping, the context (levels, existing logins …), every row checked (checkUserRow – nothing written yet:
	 * zzzzsys_user is often MyISAM, where a transaction cannot be rolled back), the rows written (writeUsers), then per new user its
	 * language variant, custom fields, log and welcome e-mail (afterUsers).
	 */
	private static function runUsers(array $read, array $mapIn, array $opt, bool $dryRun): array
	{
		$cols = self::userColumns();
		$map = self::mapping($mapIn, $cols, count(self::preview($read)['headers']));
		if (!$map) throw new RuntimeException(t('imp_err_nomap'));
		foreach (['sus_login_name', 'access_level'] as $c) if (!isset($map[$c])) throw new RuntimeException(t('imp_err_unmapped', $c));
		if (!isset($map['sus_name']) && !isset($map['sus_first_name']) && !isset($map['sus_last_name'])) {
			throw new RuntimeException(t('imp_err_unmapped', 'sus_name'));
		}
		$opt['empty'] = 'null';
		$opt['profile'] = false;
		$opt['nulltext'] = '';
		$ctx = self::userContext($opt);
		$res = ['inserted' => 0, 'updated' => 0, 'unchanged' => 0, 'failed' => 0, 'rows' => 0, 'errors' => [], 'rolled_back' => false,
			'skipped' => 0, 'skipped_logins' => [], 'welcome' => 0, 'welcome_failed' => 0, 'random' => 0];

		// 1. check every row
		$file = ['logins' => [], 'codes' => [], 'unique' => []];      // logins / user codes / unique custom field values of this file
		$rows = [];
		$first = true;
		foreach (self::rows($read) as [$line, $r]) {
			if ($first && $read['header']) { $first = false; continue; }
			$first = false;
			$res['rows']++;
			$c = self::checkUserRow($line, $r, $map, $cols, $opt, $ctx, $file);
			if ($c['skip']) {                                          // the login exists already: skipped, listed
				$res['skipped']++;
				if (count($res['skipped_logins']) < self::MAX_ERRORS) $res['skipped_logins'][] = ['line' => $line, 'login' => $c['login']];
				continue;
			}
			if ($c['errors']) {
				foreach ($c['errors'] as [$col, $value, $msg]) self::userError($res, $line, $col, $value, $msg);
				$res['failed']++;
				continue;
			}
			$rows[] = [$c['row'], $c['pw'], $c['pw'] === '' && $ctx['welcome'], $c['variant'], $line, $c['ufv']];
		}

		// 2. write – with "stop on error" only when every row is fine
		if ($dryRun || ($opt['on_error'] === 'stop' && $res['failed'])) {
			$res['rolled_back'] = !$dryRun;
			if ($dryRun) foreach ($rows as [, $pw, $sendWelcome]) { $res['inserted']++; if ($sendWelcome) $res['welcome']++; elseif ($pw === '') $res['random']++; }
			return $res;
		}
		$created = self::writeUsers($rows, $res);
		self::afterUsers($created, $res);
		return $res;
	}

	/** One error of the user import (at most MAX_ERRORS kept). */
	private static function userError(array &$res, int $line, string $col, string $value, string $msg): void
	{
		if (count($res['errors']) < self::MAX_ERRORS) $res['errors'][] = ['line' => $line, 'column' => $col, 'value' => mb_strimwidth($value, 0, 80, '…'), 'message' => $msg];
	}

	/** What the checks of the user import need once: the access levels this admin may give, all levels, the existing logins … */
	private static function userContext(array $opt): array
	{
		$all = [];
		foreach (NuAcl::levels() as $a) $all[strtolower((string)$a['sal_code'])] = $all[strtolower((string)$a['zzzzsys_access_id'])] = (string)$a['zzzzsys_access_id'];
		$existing = [];
		foreach (nu_db()->all('SELECT sus_login_name FROM zzzzsys_user') as $u) $existing[mb_strtolower((string)$u['sus_login_name'])] = true;
		return ['levels' => array_change_key_case(self::userLevels(), CASE_LOWER), 'all' => $all, 'existing' => $existing,
			'ga' => mb_strtolower((string)nu_cfg('nuConfigDBGlobeadminUsername')), 'min' => NuPwPolicy::minLength(),
			'welcome' => $opt['welcome'] && NuMail::configured()];
	}

	/**
	 * One row of the user import, checked like the user form: returns ['skip' => the login exists, 'login', 'errors' => [[column, value,
	 * message]], 'row' => the zzzzsys_user row, 'pw', 'variant', 'ufv' => custom field values]. $file keeps what must be unique within the
	 * file (logins, user codes, unique custom fields) – the line that has it first.
	 */
	private static function checkUserRow(int $line, array $r, array $map, array $cols, array $opt, array $ctx, array &$file): array
	{
		$errors = [];
		$v = [];
		foreach ($map as $col => $m) {
			$raw = $m['src'] === 'csv' ? ($r[$m['idx']] ?? '') : $m['value'];
			if ($col === 'password') { $v[$col] = $raw; continue; }            // as typed (no trimming)
			[$val, $e] = self::convert($raw, $cols[$col], $opt, $m['fmt'] ?? '');
			if ($e !== null) { $errors[] = [$col, (string)$raw, $e]; continue; }
			$v[$col] = $val === self::SKIP || $val === null ? '' : (string)$val;
		}
		$login = (string)($v['sus_login_name'] ?? '');
		$out = ['skip' => false, 'login' => $login, 'errors' => [], 'row' => [], 'pw' => '', 'variant' => '', 'ufv' => []];
		if ($errors) return ['errors' => $errors] + $out;
		$lk = mb_strtolower($login);
		if ($login === '') return ['errors' => [['sus_login_name', '', t('err_required')]]] + $out;
		if ($lk === $ctx['ga']) return ['errors' => [['sus_login_name', $login, t('user_err_globeadmin_name')]]] + $out;
		if (isset($ctx['existing'][$lk])) return ['skip' => true] + $out;
		if (isset($file['logins'][$lk])) return ['errors' => [['sus_login_name', $login, t('imp_err_dupkey', $file['logins'][$lk])]]] + $out;
		$file['logins'][$lk] = $line;

		if (($v['sus_name'] ?? '') === '') $v['sus_name'] = mb_substr(trim(($v['sus_first_name'] ?? '') . ' ' . ($v['sus_last_name'] ?? '')), 0, 50);
		if ($v['sus_name'] === '') $errors[] = ['sus_name', '', t('err_required')];
		$uc = trim((string)($v['sus_code'] ?? ''));                       // user code: unique, also within the file
		if ($uc !== '' && NuAuth::codeUnique()) {
			$ucK = mb_strtolower($uc);
			if (($owner = NuAuth::userCodeOwner($uc)) !== null) $errors[] = ['sus_code', $uc, t('user_err_code_taken', $owner['name'])];
			elseif (isset($file['codes'][$ucK])) $errors[] = ['sus_code', $uc, t('imp_err_dupkey', $file['codes'][$ucK])];
			else $file['codes'][$ucK] = $line;
		}
		$email = (string)($v['sus_email'] ?? '');
		if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = ['sus_email', $email, t('user_err_email')];
		$acc = mb_strtolower((string)($v['access_level'] ?? ''));
		if ($acc === '') $errors[] = ['access_level', '', t('err_required')];
		elseif (!isset($ctx['all'][$acc])) $errors[] = ['access_level', (string)$v['access_level'], t('imp_u_err_access')];
		elseif (!isset($ctx['levels'][$acc]) && !in_array($ctx['all'][$acc], $ctx['levels'], true)) $errors[] = ['access_level', (string)$v['access_level'], t('secchk_err_admin_level')];
		$lang = ['', ''];
		if (($v['sus_language'] ?? '') !== '') {
			$lang = self::userLanguage($v['sus_language']);
			if (!$lang) { $errors[] = ['sus_language', $v['sus_language'], t('imp_u_err_lang')]; $lang = ['', '']; }
		}
		$pw = (string)($v['password'] ?? '');
		if ($pw !== '') {
			if (mb_strlen($pw) < $ctx['min']) $errors[] = ['password', '***', t('pw_err_min', $ctx['min'])];
			elseif (strlen($pw) > 72) $errors[] = ['password', '***', t('err_too_long', 72)];
		} elseif ($ctx['welcome'] && $email === '') $errors[] = ['sus_email', '', t('welcome_err_email')];
		// custom user fields: checked like in the user form; unique also within the file
		$ufv = [];
		foreach (NuUserFields::editable('import') as $code => $f) {
			if (!isset($cols['uf_' . $code]) || !array_key_exists('uf_' . $code, $v)) continue;
			$x = (string)$v['uf_' . $code];
			$err = NuUserFields::checkValue($f, $x, '');
			if ($err === null && $x !== '' && (string)$f['is_unique'] === '1') {
				$k = $code . "\x1f" . mb_strtolower($x);
				if (isset($file['unique'][$k])) $err = t('imp_err_dupkey', $file['unique'][$k]); else $file['unique'][$k] = $line;
			}
			if ($err !== null) { $errors[] = ['uf_' . $code, $x, $err]; continue; }
			if ($x !== '') $ufv[$code] = $x;
		}
		if ($errors) return ['errors' => $errors] + $out;

		$row = ['zzzzsys_user_id' => nu_id(), 'sus_zzzzsys_access_id' => $ctx['all'][$acc]];
		foreach (['sus_name', 'sus_first_name', 'sus_last_name', 'sus_email', 'sus_code', 'sus_position', 'sus_department', 'sus_team', 'sus_additional1', 'sus_additional2'] as $c) {
			$row[$c] = ($v[$c] ?? '') === '' ? null : $v[$c];
		}
		$row['sus_language'] = $lang[0] === '' ? null : $lang[0];
		$row['sus_login_name'] = $login;
		$row['sus_expires_on'] = ($v['sus_expires_on'] ?? '') === '' ? null : nu_db()->datetime($v['sus_expires_on']);
		$row['sus_change_password'] = '1';                          // own password at the first login
		$row['sus_accessibility_features'] = '0';
		return ['row' => $row, 'pw' => $pw, 'variant' => $lang[1], 'ufv' => $ufv] + $out;
	}

	/** Writes the checked rows; returns the users created [id, row, password given, welcome, variant, line, custom field values]. */
	private static function writeUsers(array $rows, array &$res): array
	{
		$db = nu_db();
		$created = [];
		foreach ($rows as [$row, $pw, $sendWelcome, $variant, $line, $ufv]) {
			$row['sus_login_password'] = NuAuth::hash($pw !== '' ? $pw : bin2hex(random_bytes(24)));   // random: unknown to anybody
			try {
				$db->insert('zzzzsys_user', $row);
			} catch (PDOException $e) {
				self::userError($res, $line, '', '', self::dbMessage($e));
				$res['failed']++;
				continue;
			}
			$res['inserted']++;
			if ($sendWelcome) $res['welcome']++; elseif ($pw === '') $res['random']++;
			$created[] = [(string)$row['zzzzsys_user_id'], $row, $pw !== '', $sendWelcome, $variant, $line, $ufv];
		}
		return $created;
	}

	/** After writing: language variant, password history, custom fields, stamp, log and welcome e-mail of every new user. */
	private static function afterUsers(array $created, array &$res): void
	{
		foreach ($created as [$id, $row, $hasPw, $sendWelcome, $variant, $line, $ufv]) {
			if ($variant !== '') NuUserJson::set($id, 'NUNEXT_LANG_VARIANT', $variant);
			if ($hasPw) NuUserJson::passwordChanged($id, 'admin');
			$ufv += NuUserDefault::forNew($ufv, $row);   // defaults for the fields left out, worked out with the row's values
			[$ufOk] = NuUserFields::validate($ufv, $id, 'import');
			$ufDiff = NuUserFields::save($id, $ufOk);
			NuUserJson::stamp($id, true, 'import');
			NuLog::write('user_created', 'zzzzsys_user', $id, ['source' => 'csv_import', 'fields' => NuLog::diff([], array_diff_key($row, ['sus_login_password' => 1])) + $ufDiff]);
			if ($sendWelcome) {
				$err = NuWelcome::send($row);
				if ($err !== null) {
					$res['welcome']--; $res['welcome_failed']++;
					self::userError($res, $line, 'sus_email', (string)$row['sus_email'], t('welcome_failed') . ' ' . $err);
				}
			}
		}
	}

	/** Short database error without the SQL statement. */
	private static function dbMessage(PDOException $e): string
	{
		$m = (string)($e->errorInfo[2] ?? $e->getMessage());
		return mb_strimwidth(preg_replace('/\s+/', ' ', $m), 0, 200, '…');
	}
}
