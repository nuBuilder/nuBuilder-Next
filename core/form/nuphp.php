<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/**
 * Runs nuBuilder PHP code (form hooks BB/BE/BS/AS/BD/AD, lookup AB, procedures) and collects
 * what the code asks for: errors, JavaScript, form values and properties.
 */
final class NuPhp
{
	public static array $hash         = [];
	public static array $errors       = [];     // [['message' => …, 'field' => …]]
	public static array $js           = [];
	/** Index in $js of the code nuJavaScriptCallback() set: a later call replaces it (nuBuilder Forte keeps only the last one). */
	public static ?int $callbackAt    = null;
	public static array $formValues   = [];     // nuSetFormValue
	public static array $props        = [];     // nuSetProperty
	public static array $globals      = [];     // nuSetProperty(…, true)
	public static array $deleted      = [];     // nuDeleteProperty
	public static ?object $lookupRow  = null;   // nuLookupRecord
	public static array $subforms     = [];     // posted subform data for nuSubformObject
	public static array $debug        = [];
	/** Warnings / notices of the code in this request ("<event>: <message> (line n)") – shown to the globeadmin (warningsShown). */
	public static array $warnings     = [];
	public static string $output      = '';
	public static ?string $openRecord = null;   // nuReturnNewRecord(): the record the form opens after the save
	/** The procedure's own variable $result after it ran (nuBuilder's nuEvalSafe → nuRunPHPHiddenResult; the upload procedure's answer). */
	public static mixed $result       = null;
	/** The code's variable $error after it ran – nuBuilder's login hooks (nu_startup / nu_invalid_login) stop with it. */
	public static string $error       = '';
	/** Variables a hook's code reads: nu_check_password_policy gets $newPassword …, its $check comes back here. */
	public static array $vars         = [];

	/** Cells of nuFORMdata that code set (nuSetNuDataValue / nuNextSetSaveValue): [form id => [row => [field => true]]] – NuRecord saves them past read-only / hidden. */
	public static array $codeSet = [];

	public static function reset(): void
	{
		self::$errors = self::$js = self::$formValues = self::$props = self::$globals = self::$deleted = self::$debug = [];
		self::$lookupRow = null;
		self::$callbackAt = null;
		self::$output = '';
		self::$openRecord = null;
		self::$result = null;
		self::$error = '';
		self::$vars = [];
		self::$codeSet = [];
	}

	/** Loads $nuConfigIncludePHP files once (global helper functions of an installation). */
	public static function includes(): void
	{
		static $done = false;
		if ($done) return;
		$done = true;
		foreach (NuIncludes::entries('php') as $entry) {   // nuBuilder Next's folder, then nuBuilder's (NuIncludes::phpFile)
			$file = NuIncludes::phpFile($entry);
			if ($file !== null) require_once $file;
			else error_log("nuBuilder Next: \$nuConfigIncludePHP file not found: $entry");
		}
	}

	/**
	 * @return bool  false when the code reported an error (nuDisplayError) or failed
	 */
	private const EVENT_OF = ['Before Browse' => 'BB', 'Before Edit' => 'BE', 'Before Save' => 'BS', 'After Save' => 'AS', 'Before Delete' => 'BD', 'After Delete' => 'AD'];

	/** nuBuilder Forte's own core files: code that includes them finds their functions here already. */
	public const FORTE_CORE = ['nusecurity', 'nucommon', 'nudatabase', 'nuchoosesetup', 'nusession', 'nusessiondata', 'nuform', 'nuemailer', 'nusanitize'];

	/**
	 * Takes include / require of a nuBuilder Forte core file (require_once('nusecurity.php');) out of the code – the file is not
	 * part of nuBuilder Next and the include would stop the code. Lines stay as they are.
	 */
	public static function forteIncludes(string $code): string
	{
		if (stripos($code, '.php') === false) return $code;
		return (string)preg_replace('/(?<![\\w$>])(?:require|include)(?:_once)?\\s*\\(?\\s*([\'"])(?:\\.{0,2}\\/)*(?:core\\/)?(?:' . implode('|', self::FORTE_CORE) . ')\\.php\\1\\s*\\)?\\s*;/i', '', $code);
	}

	/**
	 * __FILE__ / __DIR__ in the code as in nuBuilder Forte, which runs it inside core/nucommon.php: code that finds its own
	 * files with dirname(__FILE__). '/../libs/…' reaches the application's folder next to Forte's core/ – here that is nuBuilder Forte's
	 * folder (NuBuilderLib::path()) when it has a core/ folder, else nuBuilder Next's. Lines stay as they are.
	 */
	public static function forteFileConsts(string $code): string
	{
		if (!str_contains($code, '__FILE__') && !str_contains($code, '__DIR__')) return $code;
		$base = NuBuilderLib::path();
		$core = (is_dir($base . '/core') ? $base : NU_ROOT) . '/core';
		$out = '';
		foreach (token_get_all('<?php ' . $code) as $i => $tk) {
			if ($i === 0) continue;                                   // the added open tag
			if (is_array($tk) && $tk[0] === T_FILE) $out .= var_export($core . '/nucommon.php', true);
			elseif (is_array($tk) && $tk[0] === T_DIR) $out .= var_export($core, true);
			else $out .= is_array($tk) ? $tk[1] : $tk;
		}
		return $out;
	}

	/** Set by the form page: code that ends the request itself (die('message')) gets its message shown on a page. */
	public static bool $pageGuard = false;
	/** The form API: the same as a JSON answer. $stoppedAnswer = what is true at this point (After Save: the record is saved), or a
	 *  function that makes the answer from the text (a procedure in its own window: the text is its output). */
	public static bool $guardJson = false;
	public static array|Closure|null $stoppedAnswer = null;
	private static bool $guardOn = false;
	private static ?array $active = null;                 // [label, output level] while code of the application runs

	/**
	 * At the end of a request that the application's code stopped with exit / die: its text as a message with a way back, like the message
	 * box of nuBuilder Forte – not a bare white page. Redirects, downloads and complete HTML pages of the code are left alone.
	 */
	public static function pageStopped(): void
	{
		if (self::$active === null) return;
		$last = error_get_last();
		if ($last && ($last['type'] & (E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR))) return;
		foreach (headers_list() as $hd) if (preg_match('~^(location|content-disposition):|^content-type:(?!\s*(text/html|application/json))~i', $hd)) return;
		if (headers_sent()) return;
		[$label, $level] = self::$active;
		$text = '';
		while (ob_get_level() > $level) $text = (string)ob_get_clean() . $text;
		$json = static function (array $a): void { echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); };
		if (self::$guardJson && self::$stoppedAnswer instanceof Closure && ($a = (self::$stoppedAnswer)(self::$output . $text)) !== null) { $json($a); return; }
		if (self::$guardJson ? json_decode($text) !== null : preg_match('/<(html|script|body)\b/i', $text)) { echo $text; return; }
		$plain = trim(html_entity_decode(strip_tags((string)preg_replace('/<br\s*\/?>/i', ' ', $text)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
		if (self::$guardJson) {
			$known = is_array(self::$stoppedAnswer) ? self::$stoppedAnswer : null;
			if ($known !== null && $plain === '') { $json($known + self::result()); return; }        // a plain exit in After Save: nothing to tell
			$json(($known ?? ['ok' => false]) + ['errors' => [['message' => h($plain !== '' ? $plain : t('form_err_php', $label)), 'field' => '']]]);
			return;
		}
		nu_fatal(t('form_error'), $plain !== '' ? $plain : t('form_err_php', $label), true);
	}

	/** How many pieces of form / procedure code ran in this request (NuBrowse::dropTempTable: none = no #TABLE_ID# table to drop). */
	public static int $runs = 0;

	public static function run(?string $code, array $hash, string $label, array $vars = []): bool
	{
		self::$hash = $hash;
		if ($code === null || trim($code) === '') return true;
		self::$runs++;

		require_once __DIR__ . '/nuphp_api.php';
		self::includes();

		$errorsBefore = count(self::$errors);
		$prevContext = NuDebugLog::$context;
		NuDebugLog::$context = $label;
		$code = NuHash::php($code, $hash);
		$code = preg_replace('/^\s*<\?php/', '', $code);
		$code = self::forteIncludes($code);
		$code = self::renameClashes($code);
		$code = self::forteFileConsts($code);
		// nuBuilder Forte runs the code inside nuEval($phpid): code reads $phpid (<form id>_BS …) to know its event
		if (!isset($vars['phpid']) && isset(self::EVENT_OF[$label])) $vars['phpid'] = (string)($hash['FORM_ID'] ?? '') . '_' . self::EVENT_OF[$label];

		// nuBuilder Forte's global $nuSetup (the row of zzzzsys_setup as an object): its system forms read $GLOBALS['nuSetup']->set_denied
		if (!isset($GLOBALS['nuSetup'])) $GLOBALS['nuSetup'] = (object)NuMailer::setupRow();
		set_error_handler(static function (int $no, string $str, string $file, int $line) use ($label): bool {
			if (!(error_reporting() & $no)) return false;
			$msg = "$label: $str" . (str_contains($file, 'eval') ? " (line $line)" : '');
			self::$debug[] = $msg;
			if (count(self::$warnings) < 50 && !in_array($msg, self::$warnings, true)) self::$warnings[] = $msg;
			return true;                                   // warnings/notices are logged, not fatal (like nuBuilder)
		});
		// nuBuilder Forte's request variables that its code reads directly: $_POST['nuHash'] (the hash variables of the call) and, in
		// Before / After Save, $_POST['nudata'] (nudata.php: the same objects as $nudata – a value changed there reaches the save).
		// Put back afterwards, so nested code (nuEval, hooks) and nuBuilder Next's own request see what they had.
		$postKeep = [];
		foreach (['nuHash', 'nudata'] as $k) $postKeep[$k] = array_key_exists($k, $_POST) ? [$_POST[$k]] : null;
		$_POST['nuHash'] = $hash;
		if (array_key_exists('nudata', $vars)) $_POST['nudata'] = $vars['nudata'];
		if (self::$pageGuard && !self::$guardOn) { register_shutdown_function([self::class, 'pageStopped']); self::$guardOn = true; }
		$activeBefore = self::$active;
		self::$active = $activeBefore ?? [$label, ob_get_level()];
		ob_start();
		try {
			nu_db()->native(static fn () => self::evaluate($code, $vars));   // code of the application: server-side prepares
		} catch (NuDemoBlocked $e) {                         // demo mode: the code tried to change data – no line, it is not an error in the code
			self::$errors[] = ['message' => "$label: " . $e->getMessage(), 'field' => ''];
		} catch (Throwable $e) {
			error_log("nuBuilder Next PHP $label: " . $e->getMessage() . ' line ' . $e->getLine());
			self::debugResult($label, $e, $hash);
			$u = NuAuth::user();
			self::$errors[] = [
				'message' => ($u && $u['globeadmin']) || nu_debug() || PHP_SAPI === 'cli'   // cli: nucron.php run – the administrator's own terminal / error mail
					? "$label: " . $e->getMessage() . ' (line ' . $e->getLine() . ')'
					: t('form_err_php', $label),
				'field' => '',
			];
		} finally {
			self::$active = $activeBefore;
			self::$output .= (string)ob_get_clean();
			restore_error_handler();
			foreach ($postKeep as $k => $v) { if ($v === null) unset($_POST[$k]); else $_POST[$k] = $v[0]; }
		}
		NuDebugLog::$context = $prevContext;
		if (self::$debug) self::logDebug();
		return count(self::$errors) === $errorsBefore;
	}

	/**
	 * Functions the code declares that nuBuilder Next itself already has (e.g. h() or t()) get another name in this code only:
	 * nuBuilder Forte has no such functions, so the same procedure ran there, while here PHP stopped with "Cannot redeclare" – a fatal
	 * error that cannot be caught and broke the JSON answer. Methods, ->name, ::name and new name stay; line numbers do not change.
	 */
	public static function renameClashes(string $code): string
	{
		if (!preg_match('/\bfunction\s+&?\s*[A-Za-z_]/', $code)) return $code;
		try { $tok = token_get_all('<?php ' . $code); } catch (Throwable) { return $code; }
		$sig = static fn(int $i) => is_array($tok[$i]) && in_array($tok[$i][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true);
		$prev = static function (int $i) use ($sig) { for ($j = $i - 1; $j >= 0; $j--) if (!$sig($j)) return $j; return -1; };
		$next = static function (int $i) use ($tok, $sig) { $n = count($tok); for ($j = $i + 1; $j < $n; $j++) if (!$sig($j)) return $j; return -1; };
		// declarations outside classes (brace stack: 'c' = class body)
		$stack = []; $pendingClass = false; $clash = [];
		foreach ($tok as $i => $t) {
			if (is_array($t) && in_array($t[0], [T_CLASS, T_TRAIT, T_INTERFACE, T_ENUM], true)) { $p = $prev($i); if ($p < 0 || !is_array($tok[$p]) || $tok[$p][0] !== T_DOUBLE_COLON) $pendingClass = true; }
			if ($t === '{' || (is_array($t) && in_array($t[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) { $stack[] = $pendingClass && $t === '{' ? 'c' : 'b'; if ($t === '{') $pendingClass = false; }
			elseif ($t === '}') array_pop($stack);
			if (is_array($t) && $t[0] === T_FUNCTION && !in_array('c', $stack, true)) {
				$n = $next($i);
				if ($n >= 0 && $tok[$n] === '&') $n = $next($n);
				if ($n >= 0 && is_array($tok[$n]) && $tok[$n][0] === T_STRING) {
					$name = $tok[$n][1];
					if (function_exists($name) && !(new ReflectionFunction($name))->isInternal()) $clash[strtolower($name)] = 'nu_proc_' . $name . '_' . substr(md5($code), 0, 8);
				}
			}
		}
		if (!$clash) return $code;
		$out = '';
		foreach ($tok as $i => $t) {
			if ($i === 0) continue;                        // the "<?php " added above
			if (is_array($t) && $t[0] === T_STRING && isset($clash[strtolower($t[1])])) {
				$p = $prev($i); $n = $next($i);
				$pt = $p >= 0 && is_array($tok[$p]) ? $tok[$p][0] : null;
				$skip = in_array($pt, [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_NEW, T_CONST], true)
					|| ($n >= 0 && is_array($tok[$n]) && $tok[$n][0] === T_DOUBLE_COLON);
				if (!$skip && $pt === T_FUNCTION) {          // a method of the same name stays
					$depthC = false; $st = []; $pc = false;
					for ($j = 0; $j < $i; $j++) { $x = $tok[$j];
						if (is_array($x) && in_array($x[0], [T_CLASS, T_TRAIT, T_INTERFACE, T_ENUM], true)) $pc = true;
						if ($x === '{' || (is_array($x) && in_array($x[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) { $st[] = $pc && $x === '{' ? 'c' : 'b'; if ($x === '{') $pc = false; }
						elseif ($x === '}') array_pop($st); }
					$skip = in_array('c', $st, true);
				}
				$out .= $skip ? $t[1] : $clash[strtolower($t[1])];
				continue;
			}
			$out .= is_array($t) ? $t[1] : $t;
		}
		return $out;
	}

	private static function evaluate(string $__code, array $__vars = []): void
	{
		$result = null;                                    // like nuBuilder's nuEvalSafe: what the code leaves in $result is its answer
		$error = '';                                       // nuBuilder's login hooks: a text here stops the login
		extract($__vars, EXTR_SKIP);
		try {
			eval($__code);
		} finally {
			self::$result = $result;
			self::$error = is_string($error) ? $error : '';
			if ($__vars) self::$vars = get_defined_vars();   // e.g. $check of nu_check_password_policy
		}
	}

	/** Errors already written to Debug results in this request (the same code failing in every sub-form row: one result). */
	private static array $debugged = [];

	/**
	 * An error of form code or a procedure (exception, "Call to undefined function", type error …) as a Debug result: a normal user only
	 * sees "error in the code", so the globeadmin finds the details later (the red bug icon, Debug results) – the message, the line, the
	 * user and the form / record it ran for. Flag "php error".
	 */
	private static function debugResult(string $label, Throwable $e, array $hash): void
	{
		$key = $label . '|' . $e->getMessage() . '|' . $e->getLine();
		if (isset(self::$debugged[$key]) || count(self::$debugged) >= 20 || !class_exists('NuDebugLog')) return;
		self::$debugged[$key] = true;
		$where = [];
		foreach (['FORM_ID' => 'form', 'RECORD_ID' => 'record', 'LOGIN_NAME' => 'user'] as $k => $n) {
			$v = (string)($hash[$k] ?? '');
			if ($v !== '') $where[] = $n . ' ' . $v;
		}
		$msg = $label . ': ' . $e->getMessage() . ' (line ' . $e->getLine() . ', ' . get_class($e) . ')' . ($where ? "\n" . implode(' · ', $where) : '');
		$keep = [self::$hash, self::$result, self::$error, self::$vars, self::$errors, self::$output, self::$js];
		try { NuDebugLog::write($msg, 'php error'); } catch (Throwable $ig) { nu_ignored($ig, 'debug result of a PHP error'); }
		finally { [self::$hash, self::$result, self::$error, self::$vars, self::$errors, self::$output, self::$js] = $keep; }
	}

	private static function logDebug(): void
	{
		foreach (self::$debug as $msg) error_log('nuBuilder Next PHP notice: ' . $msg);
		self::$debug = [];
	}

	/**
	 * The request's PHP warnings for the browser – only for the globeadmin (nuBuilder Forte showed them to everyone in its error
	 * message; here users never see them, the globeadmin gets a notice). [] otherwise.
	 */
	public static function warningsShown(): array
	{
		if (!self::$warnings || PHP_SAPI === 'cli') return [];
		$u = NuAuth::user();
		return $u && !empty($u['globeadmin']) ? self::$warnings : [];
	}

	/** nuJavaScriptCallback(): as nuBuilder Forte, only the last call counts – the earlier one is taken out, the new one runs last. */
	public static function setCallback(string $js): void
	{
		$at = self::$callbackAt;
		if ($at !== null && array_key_exists($at, self::$js)) array_splice(self::$js, $at, 1);
		self::$js[] = $js;
		self::$callbackAt = count(self::$js) - 1;
	}

	/** What a client request gets back. */
	public static function result(): array
	{
		$w = self::warningsShown();
		return ($w ? ['warnings' => $w] : []) + [
			'errors' => self::$errors,
			'js'     => self::$js,
			'values' => (object)self::$formValues,
			'props'  => (object)self::$props,
			'globals' => (object)self::$globals,
			'deleted' => array_keys(self::$deleted),
		];
	}

	/**
	 * Runs $fn with a fresh state and puts the previous state back afterwards – for procedures that run while a form is being
	 * rendered (display objects, iframe run objects), so what they collect does not leak into the request's own result.
	 * @return array{result: mixed, output: string, errors: array}
	 */
	public static function isolated(callable $fn): array
	{
		$keep = [self::$hash, self::$errors, self::$js, self::$formValues, self::$props, self::$globals, self::$deleted, self::$lookupRow, self::$debug, self::$output,
			self::$callbackAt];
		self::reset();
		try {
			$result = $fn();
			return ['result' => $result, 'output' => self::$output, 'errors' => self::$errors];
		} finally {
			[self::$hash, self::$errors, self::$js, self::$formValues, self::$props, self::$globals, self::$deleted, self::$lookupRow, self::$debug, self::$output,
				self::$callbackAt] = $keep;
		}
	}

	/** Runs a procedure (zzzzsys_php) by code or id, checking zzzzsys_access_php. */
	public static function procedure(string $codeOrId, array $hash, bool $trusted = false): array
	{
		// nuBuilder's nuSetProperty(name, value, true) in JavaScript calls this system procedure
		if ($codeOrId === 'nu_set_hash_cookie') {
			$name = (string)($hash['nu_set_hash_cookie_name'] ?? '');
			if (preg_match('/^\w{1,100}$/', $name) && !NuHash::isSystem($name)) {
				NuHashCookies::set($name, $hash['nu_set_hash_cookie_value'] ?? '');
				self::$globals[$name] = $hash['nu_set_hash_cookie_value'] ?? '';
			}
			return ['ok' => true];
		}
		$db  = nu_db();
		$php = $db->one('SELECT * FROM zzzzsys_php WHERE sph_code = ? OR zzzzsys_php_id = ?', [$codeOrId, $codeOrId]);
		// nuBuilder Forte 4.9 renamed its upload procedures NUUPLOADFILE… → nu_upload_file…; older form code still asks for the old name
		if (!$php && stripos($codeOrId, 'NUUPLOADFILE') === 0) {
			$new = 'nu_upload_file' . substr($codeOrId, 12);
			$php = $db->one('SELECT * FROM zzzzsys_php WHERE sph_code = ?', [$new]);
		}
		if (!$php) return ['ok' => false, 'error' => t('form_err_proc_missing', $codeOrId)];

		$u = NuAuth::user();
		if (NuImpersonate::readOnly()) return ['ok' => false, 'error' => t('imp_err_view_only')];
		// demo mode: only procedures with "Demo access" (nuBuilder's sph_demo, on when the column is missing) – and they cannot write
		if (NuDemo::active() && (string)($php['sph_demo'] ?? '1') !== '1') return ['ok' => false, 'error' => t('demo_not_available')];
		// $trusted: a button of a notification that form code made – the code chose the procedure, the person only answers
		if (!$trusted && !$u['globeadmin'] && !NuAdmin::can('procedures', 'change') && (string)$php['sph_global'] !== '1') {   // admin role "Procedures: change": every one
			[$in, $lv] = NuUserAccess::inSql('slp_zzzzsys_access_id', $u);   // main + additional access levels
			$granted = (int)$db->value("SELECT COUNT(*) FROM zzzzsys_access_php WHERE $in AND slp_zzzzsys_php_id = ?", [...$lv, $php['zzzzsys_php_id']]);
			if (!$granted) return ['ok' => false, 'error' => t('form_err_proc_denied', $codeOrId)];
		}
		self::run((string)$php['sph_php'], $hash + ['PROCEDURE_CODE' => $php['sph_code']], (string)$php['sph_code'], ['phpid' => (string)$php['zzzzsys_php_id']]);
		return ['ok' => true];
	}
}

/** Pre-fetched query result, so db_num_rows() works the same on MySQL and MSSQL. */
final class NuResult
{
	public array $rows;
	public int $pos = 0;
	public int $affected;
	public array $columns = [];

	public function __construct(PDOStatement $st)
	{
		// numeric rows keep duplicate column names (SELECT a.id, b.id) intact
		$this->rows = $st->columnCount() > 0 ? $st->fetchAll(PDO::FETCH_NUM) : [];
		$this->affected = $st->rowCount();
		for ($i = 0; $i < $st->columnCount(); $i++) {
			$m = $st->getColumnMeta($i);
			$this->columns[] = $m['name'] ?? (string)$i;
		}
	}

	/** @return array|null numeric row */
	public function next(): ?array
	{
		return $this->rows[$this->pos++] ?? null;
	}

	/** Numeric row → name => value (later duplicate names win, like MySQL assoc fetch). */
	public function assoc(array $row): array
	{
		$a = [];
		foreach ($row as $i => $v) $a[$this->columns[$i] ?? $i] = $v;
		return $a;
	}

	// PDOStatement methods that nuBuilder code calls on the result of nuRunQuery (nuBuilder returns a PDOStatement)

	private function shaped(array $row, int $mode): array|object
	{
		return match ($mode) {
			PDO::FETCH_NUM => $row,
			PDO::FETCH_ASSOC => $this->assoc($row),
			PDO::FETCH_OBJ => (object)$this->assoc($row),
			default => $this->assoc($row) + $row,                         // FETCH_BOTH
		};
	}

	public function fetch(int $mode = PDO::FETCH_BOTH): array|object|false
	{
		$row = $this->next();
		return $row === null ? false : $this->shaped($row, $mode);
	}

	public function fetchColumn(int $column = 0): mixed
	{
		$row = $this->next();
		return $row === null ? false : ($row[$column] ?? null);
	}

	public function fetchObject(): object|false
	{
		$row = $this->next();
		return $row === null ? false : (object)$this->assoc($row);
	}

	public function fetchAll(int $mode = PDO::FETCH_BOTH, int $column = 0): array
	{
		$out = [];
		while (($row = $this->next()) !== null) $out[] = $mode === PDO::FETCH_COLUMN ? ($row[$column] ?? null) : $this->shaped($row, $mode);
		return $out;
	}

	public function rowCount(): int
	{
		return $this->rows ? count($this->rows) : $this->affected;
	}

	public function columnCount(): int
	{
		return count($this->columns);
	}
}
