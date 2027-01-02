<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * First-run installer (pages/nuinstall.php): runs only while nuconfig.php is missing; afterwards it does not exist.
 *
 * Who may install: whoever can read <nuBuilder Next>/_install/setup-token.txt (written on the first visit) – proof of access to the
 * server's files, like Grafana / Jenkins. Visitors from the server itself (localhost, no proxy headers) skip the token.
 * Or: an empty file <nuBuilder Next>/install.allow (created by FTP / SFTP / file manager) proves access as well – always accepted,
 * also when the token exists (the token stays the only way when the folder is not writable for the FTP user).
 * The token file is readable for every account on the server (0644): PHP writes it as the web server's user (e.g. www-data), and
 * the FTP / SFTP user must be able to download it. The web is kept out by _install/.htaccess (Apache) as before.
 *
 * Steps: language + server check → database (test, optionally create; an existing nuBuilder Forte database needs a ticked backup –
 * see ORIGIN below) → content (empty: nuBuilder's complete system from <nuBuilder>/nubuilder4.sql, or nuBuilder Next's own install scripts) → administrator
 * (plain-text password in nuconfig.php, like nuBuilder) → options → summary → install (writes nuconfig.php, runs the database
 * steps, removes the token). Every step can be repeated; an interrupted install can simply be started again.
 */
final class NuInstall
{
	public const MAX_TOKEN_ATTEMPTS = 10;

	/*
	 * Setting 'db_origin' (zzzzsys_nunext_setting, step 0014): 'nunext' = set up by the installer on an empty database, 'legacy' =
	 * nuBuilder Next was installed before 0.8.380, 'nubuilder' = set up on an existing nuBuilder Forte database. Existing nuBuilder
	 * Forte databases are allowed: the installer and the sign-in page ask for a backup first (backupNeeded()).
	 */
	public const ORIGIN = 'db_origin';

	/** 'nunext' | 'legacy' | 'nubuilder' | '' (not known yet). */
	private static ?string $origin = null;

	public static function origin(): string
	{
		if (self::$origin !== null) return self::$origin;
		try {
			$db = nu_db();
			return self::$origin = $db->tableExists('zzzzsys_nunext_setting') ? (string)(nu_setting_value(self::ORIGIN) ?? '') : '';
		} catch (Throwable) {
			return '';
		}
	}

	public static function setOrigin(string $origin, ?NuDB $db = null): void
	{
		$db ??= nu_db();
		if (!$db->tableExists('zzzzsys_nunext_setting') || $db->value('SELECT COUNT(*) FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = ?', [self::ORIGIN])) return;
		$db->insert('zzzzsys_nunext_setting', ['zzzzsys_nunext_setting_id' => self::ORIGIN, 'setting_value' => $origin, 'updated_at' => date('Y-m-d H:i:s'), 'updated_by' => 'install']);
		self::$origin = $origin;
	}

	/** Step 0014: the origin, once ($earlier = steps applied by an earlier request: nuBuilder Next was installed before). */
	public static function markOrigin(bool $earlier): void
	{
		if (self::origin() !== '') return;
		$db = nu_db();
		$nub = $db->tableExists('zzzzsys_form') && $db->tableExists('zzzzsys_user');
		self::setOrigin($earlier ? 'legacy' : ($nub ? 'nubuilder' : 'nunext'), $db);
	}

	/**
	 * A nuBuilder Forte database that nuBuilder Next has not set up yet (nuconfig.php written by hand): the sign-in page asks for a
	 * backup before the globeadmin's first sign-in adds the own tables.
	 */
	public static function backupNeeded(): bool
	{
		try {
			if (self::origin() !== '' || NuSchema::present()) return false;
			return nu_db()->tableExists('zzzzsys_form') && nu_db()->tableExists('zzzzsys_user');
		} catch (Throwable) {
			return false;
		}
	}

	public static function configPath(): string
	{
		return getenv('NU_CONFIG') ?: NU_ROOT . '/nuconfig.php';
	}

	public static function needed(): bool
	{
		return !is_file(self::configPath());
	}

	// ------------------------------------------------------------------ access

	private static function dir(): string
	{
		$d = NU_ROOT . '/_install';
		NuSecurity::protectDir($d);
		@chmod($d, 0755);
		return $d;
	}

	/** The setup token (created on the first call); null when it cannot be written. */
	public static function token(): ?string
	{
		$f = self::dir() . '/setup-token.txt';
		if (!is_file($f)) {
			$tok = implode('-', str_split(bin2hex(random_bytes(12)), 6));
			if (@file_put_contents($f, $tok . "\n") === false) return null;
		}
		// 0644: the FTP / SFTP user is not the web server's user – 0600 would make the file unreadable for him.
		if ((@fileperms($f) & 0777) !== 0644) @chmod($f, 0644);
		$t = trim((string)@file_get_contents($f));
		return $t !== '' ? $t : null;
	}

	public static function tokenFile(): string
	{
		return NU_ROOT . '/_install/setup-token.txt';
	}

	/**
	 * Request from the server itself to PHP's built-in web server (php -S, development). Since every other server asks for
	 * the token: a reverse proxy on the same host that sends no X-Forwarded-For would make every visitor look local.
	 */
	public static function isLocal(): bool
	{
		if (PHP_SAPI !== 'cli-server') return false;
		$ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
		if (!in_array($ip, ['127.0.0.1', '::1'], true)) return false;
		foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_FORWARDED', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP'] as $h) if (!empty($_SERVER[$h])) return false;
		return true;
	}

	public static function allowFileExists(): bool
	{
		return is_file(NU_ROOT . '/install.allow');
	}

	private static function attemptsFile(): string
	{
		return self::dir() . '/attempts-' . substr(hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '')), 0, 16) . '.json';
	}

	public static function locked(): bool
	{
		$a = json_decode((string)@file_get_contents(self::attemptsFile()), true);
		return is_array($a) && (int)$a['n'] >= self::MAX_TOKEN_ATTEMPTS && (int)$a['t'] > time() - 900;
	}

	public static function checkToken(string $entered): bool
	{
		$tok = self::token();
		$norm = static fn($s) => strtolower(preg_replace('/[^a-f0-9]/i', '', $s) ?? '');
		$ok = $tok !== null && $norm($entered) !== '' && hash_equals($norm($tok), $norm($entered));
		$f = self::attemptsFile();
		if ($ok) { @unlink($f); return true; }
		$a = json_decode((string)@file_get_contents($f), true);
		$a = is_array($a) && (int)$a['t'] > time() - 900 ? $a : ['n' => 0, 't' => time()];
		$a['n']++; $a['t'] = time();
		@file_put_contents($f, json_encode($a));
		return false;
	}

	/** Removes token, attempt counters and install.allow after a successful install. */
	private const PENDING = 'finish.json';

	/** What the last part of the installation still has to set – kept in a file until it is done, also when the browser is closed. */
	public static function keepPending(array $what): void
	{
		if (!is_file(self::dir() . '/' . self::PENDING)) @file_put_contents(self::dir() . '/' . self::PENDING, json_encode($what));
	}

	/** Sets it, once nuBuilder Next's tables are there: where the database comes from, the safer settings of a new installation, the languages. */
	public static function applyPending(): void
	{
		$f = NU_ROOT . '/_install/' . self::PENDING;
		if (!is_file($f)) return;
		$w = json_decode((string)@file_get_contents($f), true);
		if (is_array($w)) {
			$existing = !empty($w['existing']);
			self::setOrigin($existing ? 'nubuilder' : 'nunext');              // step 0014 keeps it
			// records only through the form's list, read-only and hidden fields never saved from the browser … – existing installations
			// keep their settings (the Security check names them)
			if (!$existing) NuSecurity::save(NuSecurity::NEW_INSTALL);
			NuWelcome::setLangs(array_map('strval', (array)($w['langs'] ?? [])), true);   // the welcome e-mail templates only in the chosen languages
		}
		@unlink($f);
	}

	/** Removes the installer's files; $all false: what an unfinished installation still needs stays. */
	public static function cleanup(bool $all = true): void
	{
		foreach (glob(NU_ROOT . '/_install/*') ?: [] as $f) {
			if (is_file($f) && !in_array(basename($f), ['.htaccess', 'index.html'], true) && ($all || basename($f) !== self::PENDING)) @unlink($f);
		}
		@unlink(NU_ROOT . '/install.allow');
	}

	// ------------------------------------------------------------------ server check

	public static function requirements(): array
	{
		$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
		$cfgDir = dirname(self::configPath());
		return [
			// 5th element: passed, but with a note to read – shown outside the folded list of passed checks
			['PHP ≥ ' . NU_PHP_MIN, version_compare(PHP_VERSION, NU_PHP_MIN, '>='), PHP_VERSION . (NuSecurity::phpEnded() ? ' – ' . t('secchk_php_old') : '') . (NuSecurity::phpFixNote() !== '' ? ' – ' . NuSecurity::phpFixNote() : ''), true,
				NuSecurity::phpEnded() || NuSecurity::phpFixNote() !== ''],
			['PDO MySQL / MariaDB', extension_loaded('pdo_mysql'), extension_loaded('pdo_mysql') ? 'ok' : t('ins_missing'), false],
			['PDO MSSQL', extension_loaded('pdo_sqlsrv'), extension_loaded('pdo_sqlsrv') ? 'ok' : t('ins_optional'), false],
			['PDO SQLite', extension_loaded('pdo_sqlite'), extension_loaded('pdo_sqlite') ? 'ok' : t('ins_optional'), false],
			['mbstring', extension_loaded('mbstring'), extension_loaded('mbstring') ? 'ok' : t('ins_missing'), true],
			['openssl', extension_loaded('openssl'), extension_loaded('openssl') ? 'ok' : t('ins_missing'), true],
			['zip', class_exists('ZipArchive'), class_exists('ZipArchive') ? 'ok' : t('ins_zip_hint'), false],
			['sodium', function_exists('sodium_crypto_sign_verify_detached'), function_exists('sodium_crypto_sign_verify_detached') ? 'ok' : t('ins_sodium_hint'), false],   // signatures of packs / updates
			[t('ins_writable'), is_writable($cfgDir), is_writable($cfgDir) ? 'ok' : t('ins_writable_hint'), false],
			['HTTPS', $https, $https ? 'ok' : t('ins_https_hint'), false],
			...(($prot = self::protectionProbe()) === 'skip' ? [] : [[t('ins_protect'), $prot === 'ok', match ($prot) {
				'ok' => 'ok', 'open' => t('ins_protect_open'), default => t('ins_protect_unknown') }, $prot === 'open', false]]),
		];
	}

	/**
	 * Are the deny-all folders really closed to the web? A file with random content is written into _install/ and asked for
	 * through the web server itself. 'ok' = refused, 'open' = served (the server ignores .htaccess, e.g. nginx or AllowOverride
	 * None: the setup token, backups and code would be readable – the installer stops), 'unknown' = the server could not be
	 * reached from itself, 'skip' = PHP's built-in server (development; it never reads .htaccess). Once per request.
	 */
	public static function protectionProbe(): string
	{
		static $r = null;
		if ($r !== null) return $r;
		if (PHP_SAPI === 'cli-server' || PHP_SAPI === 'cli' || !function_exists('curl_init')) return $r = 'skip';
		$name = 'probe-' . bin2hex(random_bytes(8)) . '.txt';
		$body = bin2hex(random_bytes(16));
		$f = self::dir() . '/' . $name;
		if (@file_put_contents($f, $body) === false) return $r = 'unknown';
		try {
			$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
			$port = (int)($_SERVER['SERVER_PORT'] ?? ($https ? 443 : 80));
			$host = preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
			$addr = (string)($_SERVER['SERVER_ADDR'] ?? '127.0.0.1');
			if (!filter_var($addr, FILTER_VALIDATE_IP)) $addr = '127.0.0.1';
			$dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
			$url = ($https ? 'https' : 'http') . '://' . $host . ':' . $port . $dir . '/_install/' . $name;
			$ch = curl_init($url);
			curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 4, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_FOLLOWLOCATION => false,
				CURLOPT_PROXY => '', CURLOPT_NOPROXY => '*', CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0,   // only the content is compared
				CURLOPT_RESOLVE => [$host . ':' . $port . ':' . (str_contains($addr, ':') ? '[' . $addr . ']' : $addr)]]);
			$got = curl_exec($ch);
			$code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
			unset($ch);
			if ($got === false || $code === 0) return $r = 'unknown';
			return $r = is_string($got) && str_contains($got, $body) ? 'open' : 'ok';
		} finally {
			@unlink($f);
		}
	}

	public static function requirementsOk(): bool
	{
		foreach (self::requirements() as [, $ok, , $must]) if ($must && !$ok) return false;
		return extension_loaded('pdo_mysql') || extension_loaded('pdo_sqlsrv') || extension_loaded('pdo_sqlite');
	}

	// ------------------------------------------------------------------ nuBuilder next door

	/** The folder above nuBuilder Next when it holds nuBuilder (nuconfig.php + core/nuform.php). */
	public static function nuBuilderPath(?string $given = null): ?string
	{
		$p = rtrim($given !== null && $given !== '' ? $given : dirname(NU_ROOT), '/\\');
		return is_file($p . '/core/nuform.php') || is_file($p . '/nubuilder4.sql') ? $p : null;
	}

	/** Settings of nuBuilder's nuconfig.php (to suggest them). */
	public static function nuBuilderConfig(?string $path): array
	{
		if (!$path || !is_file($path . '/nuconfig.php')) return [];
		try {
			return (static function (string $__f): array { require $__f; unset($__f); return get_defined_vars(); })($path . '/nuconfig.php');
		} catch (Throwable) {
			return [];
		}
	}

	// ------------------------------------------------------------------ database

	/** @throws InvalidArgumentException|PDOException */
	public static function connect(array $db, bool $withName = true): NuDB
	{
		if (($db['type'] ?? '') === 'sqlite') return self::connectSqlite((string)$db['name'], !empty($db['create']));
		$type = $db['type'] === 'sqlsrv' ? 'sqlsrv' : 'mysql';
		if (!preg_match('/^[A-Za-z0-9.\-_:\\\\\[\]]+$/', (string)$db['host'])) throw new InvalidArgumentException(t('ins_err_host'));
		if ((string)$db['port'] !== '' && !ctype_digit((string)$db['port'])) throw new InvalidArgumentException(t('ins_err_port'));
		if (!preg_match('/^[A-Za-z0-9_\-$]{1,64}$/', (string)$db['name'])) throw new InvalidArgumentException(t('ins_err_name'));
		return new NuDB(['type' => $type, 'host' => $db['host'], 'port' => $db['port'], 'name' => $withName ? $db['name'] : '',
			'user' => $db['user'], 'password' => $db['password'], 'charset' => $type === 'mysql' ? 'utf8mb4' : '', 'collate' => '',
			'options' => $type === 'mysql' ? [PDO::ATTR_TIMEOUT => 8] : [], 'trust_cert' => !empty($db['trust'])]);
	}

	/**
	 * SQLite: the database is one file. The path must be absolute and end in .sqlite / .sqlite3 / .db; $create makes its folder (inside
	 * the program folder with a deny-all .htaccess). The file itself is made by the first connection.
	 * @throws InvalidArgumentException
	 */
	public static function connectSqlite(string $path, bool $create): NuDB
	{
		if (!extension_loaded('pdo_sqlite')) throw new InvalidArgumentException(t('ins_err_sqlite_ext'));
		$path = str_replace('\\', '/', trim($path));
		if (!preg_match('~^(/|[A-Za-z]:/)~', $path) || str_contains($path, '/../') || !preg_match('/\.(sqlite3?|db)$/i', $path) || preg_match('/[\x00-\x1f]/', $path)) {
			throw new InvalidArgumentException(t('ins_err_sqlite_path'));
		}
		$dir = dirname($path);
		if (!is_dir($dir)) {
			if (!$create) throw new InvalidArgumentException(t('ins_err_sqlite_dir', $dir));
			if (!@mkdir($dir, 0770, true) && !is_dir($dir)) throw new InvalidArgumentException(t('ins_err_sqlite_dir', $dir));
		}
		if (str_starts_with(realpath($dir) ?: $dir, realpath(NU_ROOT) ?: NU_ROOT) && !is_file($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', NuSecurity::DENY);
		if (!is_writable($dir)) throw new InvalidArgumentException(t('ins_err_sqlite_dir', $dir));
		if (is_file($path) && !is_writable($path)) throw new InvalidArgumentException(t('ins_err_sqlite_dir', $path));
		return new NuDB(['type' => 'sqlite', 'name' => $path]);
	}

	/** A proposed place of the database file: next to the web folder when that may be written to, else a protected folder of the program. */
	public static function sqliteDefault(): string
	{
		$name = (string)preg_replace('/\W+/', '', basename(NU_ROOT)) ?: 'nunext';
		$doc = rtrim(str_replace('\\', '/', (string)($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
		$up = $doc !== '' ? dirname($doc) : '';
		if ($up !== '' && $up !== '.' && is_dir($up) && is_writable($up)) return $up . '/nunext-data/' . $name . '.sqlite';
		return str_replace('\\', '/', NU_ROOT) . '/_db/' . $name . '.sqlite';
	}

	/** Can a browser fetch the file? (inside the web folder – a deny-all .htaccess helps only on Apache) */
	public static function sqliteInWeb(string $path): bool
	{
		$doc = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? '')) ?: '';
		$real = realpath(dirname($path)) ?: dirname($path);
		return $doc !== '' && str_starts_with(str_replace('\\', '/', $real) . '/', str_replace('\\', '/', $doc) . '/');
	}

	public static function createDatabase(array $db): void
	{
		if (($db['type'] ?? '') === 'sqlite') { self::connectSqlite((string)$db['name'], true); return; }
		if (!preg_match('/^[A-Za-z0-9_$\-]{1,64}$/', (string)$db['name'])) throw new RuntimeException(t('ins_err_db_name'));
		$srv = self::connect($db, false);
		if ($srv->type === 'mysql') $srv->exec('CREATE DATABASE IF NOT EXISTS `' . $db['name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
		else $srv->exec("IF DB_ID('" . $db['name'] . "') IS NULL CREATE DATABASE [" . $db['name'] . ']');
	}

	/** 'nubuilder' (nuBuilder tables there) · 'empty' · 'other' (tables, but not nuBuilder's) */
	public static function detect(NuDB $db): array
	{
		$tables = match ($db->type) {
			'mysql' => array_column($db->all('SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE()'), 't'),
			'sqlite' => NuSqlite::tables($db),
			default => array_column($db->all("SELECT TABLE_NAME AS t FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_TYPE = 'BASE TABLE'"), 't'),
		};
		$tables = array_map('strval', $tables);
		$nu = array_values(array_filter($tables, static fn($t) => str_starts_with($t, 'zzzzsys_')));
		$kind = !$tables ? 'empty' : (count(array_intersect(['zzzzsys_user', 'zzzzsys_access', 'zzzzsys_form'], $tables)) === 3 ? 'nubuilder' : 'other');
		$users = $kind === 'nubuilder' ? (int)$db->value('SELECT COUNT(*) FROM zzzzsys_user') : 0;
		$forms = $kind === 'nubuilder' ? (int)$db->value('SELECT COUNT(*) FROM zzzzsys_form') : 0;
		$old = $kind === 'nubuilder' ? count(self::missing49($db)) : 0;          // columns of 4.9 missing: a database of an older 4.x
		return ['kind' => $kind, 'tables' => count($tables), 'nu' => count($nu), 'users' => $users, 'forms' => $forms, 'old' => $old];
	}

	/** SQL files for an empty database, by choice: 'nubuilder' (complete nuBuilder system) or 'nunext' (nuBuilder Next's scripts). */
	public static function schemaFiles(string $choice, string $type, ?string $nubPath): array
	{
		if ($choice === 'nubuilder' && $type !== 'sqlsrv' && $nubPath && is_file($nubPath . '/nubuilder4.sql')) return [$nubPath . '/nubuilder4.sql'];
		return $type === 'sqlsrv'
			? [NU_ROOT . '/install/schema_mssql.sql']
			: [NU_ROOT . '/install/schema_mysql.sql', NU_ROOT . '/install/schema_mysql_forms.sql', NU_ROOT . '/install/notes_snippets_mysql.sql'];
	}

	/** Runs an SQL file statement by statement (all tables as InnoDB). @return int statements */
	public static function importFile(NuDB $db, string $file): int
	{
		nu_time_limit(600);
		$n = 0;
		foreach (self::splitSql((string)file_get_contents($file)) as $stmt) {
			if ($db->type === 'mysql') $stmt = NuSqlImport::innoDb($stmt);
			if ($db->type === 'sqlite' && ($stmt = NuSqlite::fromDump($stmt)) === '') continue;      // the MySQL scripts, made fit for SQLite
			try {
				$db->exec($stmt);
			} catch (PDOException $e) {
				throw new RuntimeException(basename($file) . ', ' . t('ins_err_statement', $n + 1) . ': ' . $e->getMessage() . ' — ' . mb_substr(trim($stmt), 0, 160), 0, $e);
			}
			$n++;
		}
		return $n;
	}

	/** Runs SQL text statement by statement (a .sql.gz / .zip read with dumpSql()). @return int statements */
	public static function importSql(NuDB $db, string $sql, string $name = 'SQL'): int
	{
		nu_time_limit(600);
		$n = 0;
		foreach (self::splitSql($sql) as $stmt) {
			if ($db->type === 'mysql') $stmt = NuSqlImport::innoDb($stmt);
			if ($db->type === 'sqlite' && ($stmt = NuSqlite::fromDump($stmt)) === '') continue;
			try {
				$db->exec($stmt);
			} catch (PDOException $e) {
				throw new RuntimeException($name . ', ' . t('ins_err_statement', $n + 1) . ': ' . $e->getMessage() . ' — ' . mb_substr(trim($stmt), 0, 160), 0, $e);
			}
			$n++;
		}
		return $n;
	}

	/** Splits SQL on ";" outside strings, quoted names and comments (MySQL's /*! … *\/ stays code; DELIMITER lines – NuSqlImport). */
	public static function splitSql(string $sql): array
	{
		return NuSqlImport::split($sql);
	}

	// ------------------------------------------------------------------ nubuilder4.sql of any 4.x version

	/** Largest dump the installer reads (unpacked). nuBuilder 4.9's nubuilder4.sql has about 1 MB. */
	public const DUMP_MAX = 64 * 1024 * 1024;
	/** Tables a nubuilder4.sql must create. */
	public const DUMP_CORE = ['zzzzsys_access', 'zzzzsys_form', 'zzzzsys_object', 'zzzzsys_php', 'zzzzsys_user'];

	/** nubuilder4.sql files copied into _install/ by FTP / SFTP or uploaded in the wizard: [file name => path]. */
	public static function dumpCandidates(): array
	{
		$out = [];
		foreach (glob(self::dir() . '/*') ?: [] as $f) {
			$b = basename($f);
			// files of the wizard itself (an upload, the checked copy) are not offered again
			if (is_file($f) && preg_match('/\.(sql|sql\.gz|zip)$/i', $b) && !str_ends_with(strtolower($b), '.checked.sql') && !str_starts_with($b, 'upload-')
				&& !str_starts_with(strtolower($b), 'nunext-lib-')) $out[$b] = $f;   // library packs of the package are not database dumps
		}
		ksort($out);
		return $out;
	}

	/** Saves an uploaded file ($_FILES entry) into _install/. @return array{0: ?string, 1: string} path or null, error text */
	public static function storeUpload(array $f): array
	{
		$err = (int)($f['error'] ?? UPLOAD_ERR_NO_FILE);
		if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) return [null, t('ins_dump_err_size', (string)nu_ini_get('upload_max_filesize'))];
		if ($err !== UPLOAD_ERR_OK || !is_uploaded_file((string)($f['tmp_name'] ?? ''))) return [null, t('ins_dump_err_upload')];
		if (!preg_match('/\.(sql|sql\.gz|zip)$/i', (string)($f['name'] ?? ''), $m)) return [null, t('ins_dump_err_type')];
		$dest = self::dir() . '/upload-' . bin2hex(random_bytes(4)) . '.' . strtolower($m[1]);
		if (!@move_uploaded_file((string)$f['tmp_name'], $dest)) return [null, t('ins_dump_err_upload')];
		@chmod($dest, 0640);
		return [$dest, ''];
	}

	/**
	 * Checks a dump of any size without reading it into memory: a .zip / .sql.gz is unpacked next to it as <name>.checked.sql (a plain
	 * .sql is used where it is), then checkDump() reads it statement by statement – the application's tables too (the installer and the
	 * database set-up start from an empty database: a complete dump of a nuBuilder Forte database is fine).
	 * @return array{ok: bool, error: string, file: string, tables: int, forms: int, size: int, mtime?: int, views?: list<string>, unfinished?: bool}
	 */
	public static function checkDumpFile(string $path, ?string $type = null): array
	{
		nu_time_limit(0);
		$plain = (string)preg_replace('/\.(sql|sql\.gz|zip)$/i', '', $path) . '.checked.sql';
		$fail = static fn(string $e) => ['ok' => false, 'error' => $e, 'file' => '', 'tables' => 0, 'forms' => 0, 'size' => 0];
		try {
			$file = NuSqlImport::plainCopy($path, $plain);
		} catch (Throwable $e) {
			return $fail($e->getMessage() === t('ins_dump_err_read') ? self::dumpReadError($path) : $e->getMessage());
		}
		try {
			$chk = self::checkDump(NuSqlImport::statements($file), true, true, false, $type);   // the database is empty: the application's tables come along
		} catch (Throwable $e) {
			$chk = ['ok' => false, 'error' => $e->getMessage()];
		}
		if (!$chk['ok']) {
			if ($file === $plain) @unlink($plain);
			return $fail((string)$chk['error']);
		}
		clearstatcache(true, $file);
		return ['ok' => true, 'error' => '', 'file' => $file, 'tables' => (int)$chk['tables'], 'forms' => (int)$chk['forms'], 'size' => (int)@filesize($file),
			'mtime' => (int)@filemtime($file), 'views' => $chk['views'] ?? [], 'unfinished' => !empty($chk['unfinished'])];
	}

	/** Result pages of the installer and the database set-up: values the server changed, a file that may have been cut off. @param array<string, mixed> $done */
	public static function importNotes(array $done): string
	{
		$out = '';
		foreach ([!empty($done['changed']) ? t('rst_changed', implode(' · ', (array)$done['changed'])) : '', !empty($done['unfinished']) ? t('ins_dump_unfinished') : ''] as $x) {
			if ($x !== '') $out .= '<div class="small mb-1 text-warning-emphasis text-start nuImportNote">' . h($x) . '</div>';
		}
		return $out;
	}

	/** Why a dump cannot be read: a .zip without / with several .sql files, or simply unreadable. */
	public static function dumpReadError(string $path): string
	{
		if (str_ends_with(strtolower($path), '.zip') && class_exists('ZipArchive')) {
			$z = new ZipArchive();
			if ($z->open($path) !== true) return t('ins_dump_err_read');
			$sqls = NuSqlImport::zipSql($z);
			$pick = NuSqlImport::zipPick($z);
			$z->close();
			if (!$sqls) return t('ins_dump_err_zip_none');
			if ($pick === null) return t(preg_grep('~(^|/)nubuilder4\.sql$~i', $sqls) ? 'ins_dump_err_zip_two' : 'ins_dump_err_zip_many');
		}
		return t('ins_dump_err_read');
	}

	/** The SQL text of a .sql, .sql.gz or .zip (its nubuilder4.sql, otherwise its only .sql file); null when it cannot be read. */
	public static function dumpSql(string $path): ?string
	{
		$name = strtolower($path);
		if (str_ends_with($name, '.sql.gz')) {
			if (!function_exists('gzdecode')) return null;
			$raw = @file_get_contents($path, false, null, 0, self::DUMP_MAX);
			$sql = is_string($raw) ? @gzdecode($raw, self::DUMP_MAX) : false;
			return is_string($sql) ? $sql : null;
		}
		if (str_ends_with($name, '.zip')) {
			if (!class_exists('ZipArchive')) return null;
			$z = new ZipArchive();
			if ($z->open($path) !== true) return null;
			$pick = NuSqlImport::zipPick($z);
			$st = $pick !== null ? $z->statIndex($pick) : false;
			$sql = $st && (int)$st['size'] <= self::DUMP_MAX ? $z->getFromIndex((int)$pick) : false;
			$z->close();
			return is_string($sql) ? $sql : null;
		}
		$sz = @filesize($path);
		if ($sz === false || $sz > self::DUMP_MAX) return null;
		$sql = @file_get_contents($path);
		return is_string($sql) ? $sql : null;
	}

	/** One CREATE TABLE / INDEX / VIEW / TRIGGER of SQLite and nothing behind it: exec() would run a second statement (ATTACH writes files). */
	private static function oneSqliteDefinition(string $sql): bool
	{
		$code = preg_replace('~\'[^\']*+\'|"[^"]*+"|`[^`]*+`|\[[^\]]*+\]|--[^\n]*+|/\*.*?(?:\*/|\z)~s', ' x ', $sql);
		if (!is_string($code)) return false;
		$code = rtrim($code, "; \t\r\n");
		if (preg_match('/^(CREATE\s+(TABLE|(UNIQUE\s+)?INDEX|VIEW)|(DELETE\s+FROM|INSERT\s+INTO)\s+sqlite_sequence)\b/i', $code)) return !str_contains($code, ';');
		return preg_match('/^CREATE\s+TRIGGER\b.*\bBEGIN\b.*\bEND$/is', $code) === 1
			&& preg_match('/;\s*(?!INSERT\b|UPDATE\b|DELETE\b|REPLACE\b|SELECT\b|WITH\b|END\b)\S/i', $code) === 0;
	}

	/**
	 * Checks a nubuilder4.sql before it runs: only nuBuilder's own tables (zzzzsys_…) are created, filled, changed or dropped, besides
	 * SET, transactions, LOCK TABLES and nuBuilder 4.5's views. Refused: other tables, other databases (USE, CREATE / DROP DATABASE),
	 * users and rights, files (INTO OUTFILE, LOAD DATA), triggers, routines, events and an explicit DEFINER.
	 * views: the views the dump creates (not mysqldump's stand-ins, not nuBuilder Forte 4.5's own).
	 * $anyTable (Reset database in developer mode): tables of the application too (a complete dump of a nuBuilder database);
	 * the other rules stay. $own (a backup this installation made): the code of its views and routines is taken as it is – INTO OUTFILE in
	 * a procedure is no reason to refuse the restore. @return array{ok: bool, error: string, tables: int, forms: int, users: int, app: int, views: list<string>, unfinished?: bool}
	 * $type: the kind of the database it goes into (null = the connected one): the SQL of a SQLite backup is for SQLite only.
	 */
	public static function checkDump(string|iterable $sql, bool $anyTable = false, bool $needCore = true, bool $own = false, ?string $type = null): array
	{
		$res = ['ok' => false, 'error' => '', 'tables' => 0, 'forms' => 0, 'users' => 0, 'app' => 0, 'views' => []];
		$created = [];
		$tbl = $anyTable ? '(?|`((?:[^`]|``)+)`|(\w+))' : '`?(zzzzsys_\w+)`?';      // any name MySQL allows: `Price list (2)`
		$obj = '(?:`(?:[^`]|``)+`|\w+)';
		$insert = '/^(INSERT(?:\s+IGNORE)?|REPLACE)\s+INTO\s+' . $tbl . '\s*(\((?:`(?:[^`]|``)*`|[^)`])*\)\s*)?VALUES\b/i';
		foreach (is_string($sql) ? self::splitSql($sql) : $sql as $stmt) {
			$s = trim((string)preg_replace('#^/\*!\d*\s*(.*?)\s*\*/$#s', '$1', trim($stmt)));
			if ($s === '') continue;
			if ($anyTable && str_starts_with($s, NuSqlite::RAW)) {               // SQLite's own definitions in a backup of a SQLite database
				if (($type ?? nu_db()->type) !== 'sqlite') return ['ok' => false, 'error' => t('ins_dump_err_sqlite')] + $res;
				$s = ltrim(substr($s, strlen(NuSqlite::RAW)));
				if (!self::oneSqliteDefinition($s)) return ['ok' => false, 'error' => t('ins_dump_err_stmt', mb_substr((string)preg_replace('/\s+/', ' ', $s), 0, 80))] + $res;
				if (preg_match('/^CREATE\s+TABLE\s+("(?:[^"]|"")+"|\'(?:[^\']|\'\')+\'|`[^`]+`|\[[^\]]+\]|[^\s(]+)/i', $s, $m)) $created[strtolower(trim($m[1], '"\'`[]'))] = 1;
				continue;
			}
			$bad = static fn() => ['ok' => false, 'error' => t('ins_dump_err_stmt', mb_substr((string)preg_replace('/\s+/', ' ', $s), 0, 80)), 'tables' => 0, 'forms' => 0, 'users' => 0, 'app' => 0,
				'views' => []];
			if (preg_match($insert, $s, $m)) {
				// VALUES with literals only (strings, numbers, NULL, hex) – no sub-queries or functions such as LOAD_FILE()
				$vals = (string)preg_replace("/'(?:[^'\\\\]++|\\\\.|'')*+'/s", "''", substr($s, strlen($m[0])));
				$vals = (string)preg_replace('/\bCAST\(0x[0-9a-f]+ AS CHAR\)|\b(NULL|TRUE|FALSE|0x[0-9a-f]+|_(binary|utf8mb4|utf8mb3|utf8|latin1))\b|-?\d+(\.\d+)?(e[+-]?\d+)?|\'\'/i', '', $vals);
				if (!preg_match('/^[\s(),]*$/', $vals)) return $bad();
				if (!preg_match('/^\s*+\([\s,]*+\)(?:\s*+,\s*+\([\s,]*+\))*+\s*+$/', $vals)) return ['ok' => false, 'error' => t('ins_dump_err_cut')] + $res;      // ends inside a row
				if (strtolower($m[2]) === 'zzzzsys_form') $res['forms'] += substr_count($vals, '(');
				if (strtolower($m[2]) === 'zzzzsys_user') $res['users'] += substr_count($vals, '(');
				continue;
			}
			// a view (mysqldump's DEFINER is already gone – NuSqlImport::plainCreate): recorded, so the check can say a user without CREATE VIEW loses it
			if (stripos($s, 'VIEW') !== false && ($v = NuSqlImport::viewStmt($stmt))) {
				$body = $v['body'];
				$named = $anyTable || preg_match('/^' . $tbl . '$/i', '`' . $v['name'] . '`');
				$legacy = in_array(strtolower($v['name']), self::LEGACY_VIEWS, true);
				if ((!$own && preg_match('/\b(INTO\s+(OUT|DUMP)FILE|LOAD_FILE\s*\()/i', $body)) || !$named) return $bad();
				if (!preg_match($anyTable ? '/^(SELECT|WITH|\()/i' : '/^SELECT\b/i', ltrim($body))) return $bad();
				if (!$v['stub'] && !$legacy) $res['views'][$v['name']] = true;
				continue;
			}
			$routine = $anyTable && preg_match('/^CREATE\s+(OR\s+REPLACE\s+)?(TRIGGER|PROCEDURE|(AGGREGATE\s+)?FUNCTION|EVENT|SEQUENCE|PACKAGE(\s+BODY)?)\s+/i', $s) === 1;
			// a comment or default of a table may say "INTO OUTFILE": only the code outside strings counts there
			$code = $routine ? $s : (string)preg_replace("/'(?:[^'\\\\]++|\\\\.|'')*+'/s", "''", $s);
			if (!($own && $routine) && preg_match($routine ? '/\b(INTO\s+(OUT|DUMP)FILE|LOAD_FILE\s*\()/i' : '/\b(INTO\s+(OUT|DUMP)FILE|LOAD_FILE\s*\(|DEFINER\s*=)/i', $code)) return $bad();      // a routine has lost its owner (plainCreate); what its code says is a text
			if (preg_match('/^(START\s+TRANSACTION|BEGIN|COMMIT|UNLOCK\s+TABLES)$/i', $s)) continue;
			if (preg_match('/^SET\s/i', $s) && !preg_match('/^SET\s+(GLOBAL|PASSWORD|ROLE|DEFAULT\s+ROLE|@@GLOBAL)\b/i', $s)) continue;
			if (preg_match('/^LOCK\s+TABLES\s+' . $tbl . '\s+WRITE$/i', $s)) continue;
			if (preg_match('/^CREATE\s+TABLE\s+(IF\s+NOT\s+EXISTS\s+)?' . $tbl . '\s*\(/i', $s, $m)) { $created[strtolower($m[2])] = 1; continue; }
			if (preg_match('/^(ALTER\s+TABLE|DROP\s+TABLE(\s+IF\s+EXISTS)?|DROP\s+VIEW(\s+IF\s+EXISTS)?)\s+' . $tbl . '(\s|$)/i', $s)) continue;
			// nuBuilder 4.5: zzzzsys_object_list / zzzzsys_report_data / zzzzsys_run_list as views (upgradeTo49 replaces them as 4.9 does)
			if (preg_match('/^CREATE\s+(OR\s+REPLACE\s+)?(ALGORITHM\s*=\s*\w+\s+)?(SQL\s+SECURITY\s+(DEFINER|INVOKER)\s+)?VIEW\s+' . $tbl . '\s+AS\s+SELECT\b/i', $s)) continue;
			// a complete dump: views of the application, routines, triggers, events and MariaDB sequences – as nuBuilder Next's
			// own backups write them (without DEFINER, refused above)
			if ($anyTable) {
				if (preg_match('/^CREATE\s+(OR\s+REPLACE\s+)?(ALGORITHM\s*=\s*\w+\s+)?(SQL\s+SECURITY\s+(DEFINER|INVOKER)\s+)?VIEW\s+' . $tbl . '\s+AS\s+(SELECT|WITH|\()/i', $s)) continue;
				if ($routine) continue;
				if (preg_match('/^DROP\s+(TRIGGER|PROCEDURE|FUNCTION|EVENT|SEQUENCE|PACKAGE(\s+BODY)?)\s+(IF\s+EXISTS\s+)?' . $obj . '$/i', $s)) continue;
				if (preg_match('/^DO\s+SETVAL\s*\(\s*' . $obj . '\s*,\s*-?\d+\s*,\s*[01]\s*\)$/i', $s)) continue;
			}
			return $bad();
		}
		$missing = $needCore ? array_diff(self::DUMP_CORE, array_keys($created)) : [];   // $needCore false: a backup of nuBuilder Next's own tables
		if ($missing) { $res['error'] = t('ins_dump_err_core', implode(', ', $missing)); return $res; }
		$res['ok'] = true;
		$res['unfinished'] = !is_string($sql) && NuSqlImport::$unfinished;      // the end line of the program that made it is missing
		$res['views'] = array_keys($res['views']);
		$res['tables'] = count($created);
		$res['app'] = count(array_filter(array_keys($created), static fn($t) => !str_starts_with($t, 'zzzzsys_')));
		return $res;
	}

	/** Views of nuBuilder Forte 4.5 that 4.9 replaced (upgradeTo49 drops them; zzzzsys_report_data becomes a table). */
	public const LEGACY_VIEWS = ['zzzzsys_object_list', 'zzzzsys_run_list', 'zzzzsys_report_data'];

	/**
	 * Columns of nuBuilder Forte 4.9 an existing database lacks ("table.column") – a database of an older 4.x version (MySQL only;
	 * tables that do not exist at all are not counted: upgradeTo49 creates them). @return list<string>
	 */
	public static function missing49(NuDB $db): array
	{
		if ($db->type === 'sqlsrv') return [];
		$cols = [];
		foreach ($db->all('SELECT TABLE_NAME AS t, COLUMN_NAME AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE ?', ['zzzzsys\_%']) as $r) {
			$cols[strtolower((string)$r['t'])][strtolower((string)$r['c'])] = true;
		}
		$out = [];
		foreach (self::tables49() as $t => $defs) {
			if (!isset($cols[$t])) continue;
			foreach (array_keys($defs) as $c) if (!isset($cols[$t][strtolower($c)])) $out[] = $t . '.' . $c;
		}
		return $out;
	}

	/**
	 * An existing nuBuilder Forte database of a version before 4.9 brought to 4.9's structure (upgradeTo49), then the tables of
	 * nuBuilder Next's install scripts that are still missing (CREATE TABLE IF NOT EXISTS / INSERT IGNORE – existing rows stay).
	 * @return array{tables: int, columns: int, changed: int, statements: int}
	 */
	public static function upgradeExisting(NuDB $db): array
	{
		$up = self::upgradeTo49($db);
		$n = 0;
		foreach (self::schemaFiles('nunext', $db->type, null) as $f) $n += self::importFile($db, $f);
		return $up + ['statements' => $n];
	}

	/** Column definitions of nuBuilder 4.9 (install/nubuilder49_tables.sql): [table => [column => definition]], in table order. */
	public static function tables49(): array
	{
		$out = [];
		foreach (self::splitSql((string)@file_get_contents(NU_ROOT . '/install/nubuilder49_tables.sql')) as $s) {
			if (!preg_match('/^CREATE TABLE IF NOT EXISTS `(\w+)`\s*\((.*)\)\s*ENGINE/is', $s, $m)) continue;
			foreach (preg_split('/,\s*\n\s*/', trim($m[2])) ?: [] as $line) {
				if (preg_match('/^`(\w+)`\s+(.+)$/s', trim($line), $c)) $out[$m[1]][$c[1]] = trim($c[2]);
			}
		}
		return $out;
	}

	/**
	 * Brings a database made from the nubuilder4.sql of an older 4.x version to the structure of nuBuilder 4.9 (MySQL) – what
	 * nuBuilder's own update does with nuAlterSystemTables(), nuCreateJSONColumns() and nuCopySystemTables():
	 *  1. nuBuilder 4.5's views zzzzsys_object_list / zzzzsys_run_list are dropped, zzzzsys_report_data becomes 4.9's table;
	 *  2. missing tables are created from install/nubuilder49_tables.sql;
	 *  3. nuBuilder 4.9's ALTER list (ALTER_49) adapted to 4.9's own nubuilder4.sql, the zzzzsys_setup defaults and nuBuilder's renames
	 *     of system procedure codes (UPDATE_49);
	 *  4. every column of 4.9 that is still missing (the *_json columns …) with 4.9's definition.
	 * A 4.9 dump comes out unchanged. nuBuilder's own system records (its forms) stay those of the dump – nuBuilder updates them
	 * with its own update. @return array{tables: int, columns: int, changed: int}
	 */
	public static function upgradeTo49(NuDB $db): array
	{
		$sum = ['tables' => 0, 'columns' => 0, 'changed' => 0];
		if ($db->type === 'sqlsrv') return $sum;                   // SQLite: information_schema and the ALTERs through NuSqlite
		$read = static function () use ($db): array {
			$out = [];
			foreach ($db->all('SELECT TABLE_NAME AS t, TABLE_TYPE AS k FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()') as $r) $out[(string)$r['t']] = ['_kind' => (string)$r['k']];
			foreach ($db->all('SELECT TABLE_NAME AS t, COLUMN_NAME AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()') as $r) {
				if (isset($out[(string)$r['t']])) $out[(string)$r['t']][strtolower((string)$r['c'])] = true;
			}
			return $out;
		};
		$have = $read();
		foreach (['zzzzsys_object_list', 'zzzzsys_run_list', 'zzzzsys_report_data'] as $v) {
			if (!isset($have[$v])) continue;
			if ($have[$v]['_kind'] === 'VIEW') $db->exec('DROP VIEW `' . $v . '`');
			elseif ($v !== 'zzzzsys_report_data' || !isset($have[$v]['zzzzsys_report_data_id'])) $db->exec('DROP TABLE `' . $v . '`');
		}
		$count = static fn(array $h) => count(array_filter(array_keys($h), static fn($t) => str_starts_with($t, 'zzzzsys_') && !str_starts_with($t, 'zzzzsys_nunext_')));
		$before = $count($read());
		foreach (self::splitSql((string)file_get_contents(NU_ROOT . '/install/nubuilder49_tables.sql')) as $s) $db->exec($s);
		$have = $read();
		$sum['tables'] = $count($have) - $before;
		$add = static function (string $t, string $c, string $def) use ($db, &$have, &$sum): void {
			if (!isset($have[$t]) || isset($have[$t][strtolower($c)])) return;
			if (preg_match('/\sAFTER\s+`?(\w+)`?$/i', $def, $m) && !isset($have[$t][strtolower($m[1])])) $def = (string)preg_replace('/\sAFTER\s+`?\w+`?$/i', '', $def);
			$db->exec("ALTER TABLE `$t` ADD `$c` $def");
			$have[$t][strtolower($c)] = true;
			$sum['columns']++;
		};
		foreach (self::ALTER_49 as [$op, $t, $c, $def]) {
			if ($op === 'add') { $add($t, $c, $def); continue; }
			if (!isset($have[$t][strtolower($c)])) continue;
			if ($op === 'change') {
				// only when the type differs from 4.9's (a 4.9 dump stays as it is)
				$want = strtolower((string)preg_replace('/\s.*$/s', '', trim((string)preg_replace('/^`?\w+`?\s+/', '', $def))));
				$is = strtolower((string)$db->value('SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$t, $c]));
				$newName = (string)preg_replace('/^`?(\w+)`?\s.*$/s', '$1', $def);
				if ($newName === $c && preg_replace('/\(\d+\)$/', '', $is) === preg_replace('/\(\d+\)$/', '', $want) && (str_contains($want, '(') ? $is === $want : true)) continue;
				$db->exec("ALTER TABLE `$t` CHANGE `$c` $def");
				if ($newName !== $c) { unset($have[$t][strtolower($c)]); $have[$t][strtolower($newName)] = true; }
			} else {
				$db->exec("ALTER TABLE `$t` DROP `$c`");
				unset($have[$t][strtolower($c)]);
			}
			$sum['changed']++;
		}
		// zzzzsys_setup: nuBuilder fills the three columns it adds
		foreach (self::SETUP_49 as $c => [$def, $value]) {
			if (!isset($have['zzzzsys_setup']) || isset($have['zzzzsys_setup'][$c])) continue;
			$add('zzzzsys_setup', $c, $def);
			$db->run("UPDATE zzzzsys_setup SET `$c` = ?", [$value]);
		}
		foreach (self::UPDATE_49 as [$t, $sql]) if (isset($have[$t])) $db->exec($sql);
		foreach (self::tables49() as $t => $defs) {
			$prev = null;
			foreach ($defs as $c => $def) {
				$add($t, $c, $def . ($prev !== null ? ' AFTER `' . $prev . '`' : ''));
				$prev = $c;
			}
		}
		return $sum;
	}

	/**
	 * nuBuilder 4.9's nuAlterSystemTables() (core/nusystemupdatelibs.php), adapted to 4.9's own nubuilder4.sql: sal_group VARCHAR(80)
	 * (the update: 100), set_include TEXT (the update: LONGTEXT), zzzzsys_email_log keeps DATETIME (the update changes it to TIMESTAMP),
	 * the DROP of zzzzsys_prompt_generator.sph_template and the pdf_temp columns only where they exist. [op, table, column, definition]
	 */
	public const ALTER_49 = [
		['add', 'zzzzsys_debug', 'deb_flag', 'VARCHAR(50) NULL DEFAULT NULL AFTER deb_message'],
		['add', 'zzzzsys_debug', 'deb_user_id', 'VARCHAR(25) NULL DEFAULT NULL AFTER deb_added'],
		['change', 'zzzzsys_object', 'sob_input_count', 'sob_input_count VARCHAR(15) NULL DEFAULT NULL'],
		['change', 'zzzzsys_object', 'sob_all_order', "sob_all_order INT(11) NULL DEFAULT '0'"],
		['add', 'zzzzsys_object', 'sob_select_2', "VARCHAR(1) NULL DEFAULT '0' AFTER sob_select_multiple"],
		['add', 'zzzzsys_object', 'sob_input_datalist', 'TEXT NULL DEFAULT NULL AFTER sob_input_javascript'],
		['add', 'zzzzsys_object', 'sob_input_attribute', 'VARCHAR(1000) NULL DEFAULT NULL AFTER sob_input_datalist'],
		['add', 'zzzzsys_object', 'sob_input_icon', 'VARCHAR(50) NULL DEFAULT NULL AFTER sob_input_type'],
		['add', 'zzzzsys_object', 'sob_input_file_target', "VARCHAR(1) NULL DEFAULT '0' AFTER sob_input_attribute"],
		['add', 'zzzzsys_object', 'sob_run_target', 'VARCHAR(1) NULL DEFAULT NULL AFTER sob_run_method'],
		['add', 'zzzzsys_object', 'sob_run_type', 'VARCHAR(1) NULL DEFAULT NULL AFTER sob_run_target'],
		['add', 'zzzzsys_object', 'sob_display_procedure', 'VARCHAR(25) NULL DEFAULT NULL AFTER sob_display_sql'],
		['add', 'zzzzsys_object', 'sob_all_event', 'VARCHAR(1) NULL DEFAULT NULL AFTER sob_all_access'],
		['add', 'zzzzsys_object', 'sob_all_style_type', 'VARCHAR(15) NULL DEFAULT NULL AFTER sob_all_event'],
		['add', 'zzzzsys_object', 'sob_all_style', 'VARCHAR(1000) NULL DEFAULT NULL AFTER sob_all_style_type'],
		['add', 'zzzzsys_object', 'sob_all_json', 'MEDIUMTEXT NULL DEFAULT NULL AFTER sob_image_zzzzsys_file_id'],
		['add', 'zzzzsys_object', 'sob_all_access_condition', 'VARCHAR(1000) NULL DEFAULT NULL AFTER sob_all_access'],
		['add', 'zzzzsys_object', 'sob_select_procedure', 'VARCHAR(25) NULL DEFAULT NULL AFTER sob_select_sql'],
		['add', 'zzzzsys_form', 'sfo_browse_title_multiline', "VARCHAR(1) NULL DEFAULT '0' AFTER sfo_browse_rows_per_page"],
		['add', 'zzzzsys_form', 'sfo_browse_autoresize_columns', 'VARCHAR(1) NULL DEFAULT NULL AFTER sfo_browse_title_multiline'],
		['add', 'zzzzsys_form', 'sfo_breadcrumb_title', 'VARCHAR(100) NULL DEFAULT NULL AFTER sfo_description'],
		['add', 'zzzzsys_form', 'sfo_browse_javascript', 'MEDIUMTEXT NULL DEFAULT NULL AFTER sfo_javascript'],
		['add', 'zzzzsys_form', 'sfo_edit_javascript', 'MEDIUMTEXT NULL DEFAULT NULL AFTER sfo_browse_javascript'],
		['add', 'zzzzsys_form', 'sfo_style', 'MEDIUMTEXT NULL DEFAULT NULL AFTER sfo_edit_javascript'],
		['add', 'zzzzsys_form', 'sfo_mobile_view', 'VARCHAR(1) NULL DEFAULT NULL AFTER sfo_style'],
		['add', 'zzzzsys_form', 'sfo_group', 'VARCHAR(100) NULL DEFAULT NULL AFTER sfo_description'],
		['add', 'zzzzsys_form', 'sfo_status', 'VARCHAR(1) NULL DEFAULT NULL AFTER sfo_group'],
		['add', 'zzzzsys_form', 'sfo_browse_target', 'VARCHAR(1) NULL DEFAULT NULL AFTER sfo_browse_redirect_form_id'],
		['add', 'zzzzsys_session', 'sss_hashcookies', 'MEDIUMTEXT NULL DEFAULT NULL AFTER sss_access'],
		['add', 'zzzzsys_session', 'sss_login_time', 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER sss_time'],
		['add', 'zzzzsys_tab', 'syt_access', 'VARCHAR(1) NULL DEFAULT NULL AFTER syt_help'],
		['add', 'zzzzsys_user', 'sus_code', 'VARCHAR(50) DEFAULT NULL AFTER sus_name'],
		['add', 'zzzzsys_user', 'sus_position', 'VARCHAR(50) DEFAULT NULL AFTER sus_code'],
		['add', 'zzzzsys_user', 'sus_department', 'VARCHAR(50) DEFAULT NULL AFTER sus_position'],
		['add', 'zzzzsys_user', 'sus_team', 'VARCHAR(50) DEFAULT NULL AFTER sus_department'],
		['add', 'zzzzsys_user', 'sus_additional1', 'VARCHAR(100) DEFAULT NULL AFTER sus_email'],
		['add', 'zzzzsys_user', 'sus_additional2', 'VARCHAR(100) DEFAULT NULL AFTER sus_additional1'],
		['add', 'zzzzsys_user', 'sus_expires_on', 'DATETIME DEFAULT NULL AFTER sus_login_password'],
		['add', 'zzzzsys_user', 'sus_json', 'MEDIUMTEXT NULL DEFAULT NULL AFTER sus_expires_on'],
		['add', 'zzzzsys_user', 'sus_accessibility_features', 'VARCHAR(1) NULL DEFAULT NULL AFTER sus_expires_on'],
		['add', 'zzzzsys_user', 'sus_change_password', 'VARCHAR(1) NULL DEFAULT NULL AFTER sus_expires_on'],
		['add', 'zzzzsys_user', 'sus_permission', 'VARCHAR(1000) NULL DEFAULT NULL AFTER sus_additional2'],
		['add', 'zzzzsys_user', 'sus_last_name', 'VARCHAR(30) NULL DEFAULT NULL AFTER sus_name'],
		['add', 'zzzzsys_user', 'sus_first_name', 'VARCHAR(30) NULL DEFAULT NULL AFTER sus_name'],
		['add', 'zzzzsys_access', 'sal_use_2fa', 'VARCHAR(1) NULL DEFAULT NULL AFTER sal_zzzzsys_form_id'],
		['add', 'zzzzsys_access', 'sal_group', 'VARCHAR(80) NULL DEFAULT NULL AFTER sal_description'],
		['add', 'zzzzsys_access_form', 'slf_data_mode', 'VARCHAR(2) DEFAULT NULL AFTER slf_print_button'],
		['add', 'zzzzsys_access_form', 'slf_form_type', 'VARCHAR(2) DEFAULT NULL AFTER slf_data_mode'],
		['add', 'zzzzsys_php', 'sph_global', "VARCHAR(1) NULL DEFAULT '0' AFTER sph_system"],
		['add', 'zzzzsys_php', 'sph_template', "VARCHAR(1) NULL DEFAULT '0' AFTER sph_global"],
		['add', 'zzzzsys_php', 'sph_demo', "VARCHAR(1) NULL DEFAULT '1' AFTER sph_global"],
		['add', 'zzzzsys_php', 'sph_status', 'VARCHAR(1) NULL DEFAULT NULL AFTER sph_group'],
		['add', 'zzzzsys_php', 'sph_category', 'VARCHAR(100) NULL DEFAULT NULL AFTER sph_group'],
		['add', 'zzzzsys_php', 'sph_javascript', 'TEXT NULL DEFAULT NULL AFTER sph_php'],
		['add', 'zzzzsys_php', 'sph_javascript_active', 'VARCHAR(1) NULL DEFAULT NULL AFTER sph_javascript'],
		['add', 'zzzzsys_setup', 'set_smtp_use_ssl', "VARCHAR(1) NULL DEFAULT '1' AFTER set_smtp_use_authentication"],
		['add', 'zzzzsys_format', 'srm_default', 'VARCHAR(1) NULL DEFAULT NULL AFTER srm_type'],
		['change', 'zzzzsys_report', 'sre_zzzzsys_php_id', 'sre_zzzzsys_php_id VARCHAR(200) NULL DEFAULT NULL'],
		['add', 'zzzzsys_select', 'sse_code', 'VARCHAR(50) NULL DEFAULT NULL AFTER zzzzsys_select_id'],
		['change', 'zzzzsys_code_snippet', 'cot_updated_on', 'cot_updated_on TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'],
		['add', 'zzzzsys_code_snippet', 'cot_group', 'VARCHAR(80) NULL DEFAULT NULL AFTER cot_description'],
		['add', 'zzzzsys_code_snippet', 'cot_template', 'VARCHAR(1) NULL DEFAULT NULL AFTER cot_scope'],
		['add', 'zzzzsys_cloner', 'clo_tables_include', 'MEDIUMTEXT NULL DEFAULT NULL AFTER clo_iframe_forms'],
		['add', 'zzzzsys_cloner', 'clo_tables_exclude', 'MEDIUMTEXT NULL DEFAULT NULL AFTER clo_tables_include'],
		['change', 'zzzzsys_app_cloner', 'cla_create_database', 'cla_target_db_mode VARCHAR(10)'],
		['add', 'zzzzsys_app_cloner', 'cla_copy_files_mode', 'VARCHAR(10) NULL DEFAULT NULL AFTER cla_copy_files'],
		['add', 'zzzzsys_email_template', 'emt_template', "VARCHAR(1) NULL DEFAULT '0' AFTER emt_group"],
		['add', 'zzzzsys_email_template', 'emt_category', 'VARCHAR(100) NULL DEFAULT NULL AFTER emt_group'],
		['add', 'pdf_temp', 'pdf_code', 'VARCHAR(100) NULL DEFAULT NULL AFTER pdf_added_by'],
		['add', 'pdf_temp', 'pdf_tag', 'VARCHAR(100) NULL DEFAULT NULL AFTER pdf_code'],
		['add', 'zzzzsys_config', 'cfg_title', 'VARCHAR(50) NULL DEFAULT NULL AFTER cfg_category'],
		['add', 'zzzzsys_prompt_generator', 'pge_tag', 'VARCHAR(3000) NULL DEFAULT NULL AFTER pge_prompt'],
		['add', 'zzzzsys_prompt_generator', 'pge_template', 'VARCHAR(1) NULL DEFAULT NULL AFTER pge_tag'],
		['drop', 'zzzzsys_prompt_generator', 'sph_template', ''],
		['add', 'zzzzsys_prompt_generator', 'pge_instruction', 'VARCHAR(3000) NULL DEFAULT NULL AFTER pge_template'],
		['add', 'zzzzsys_item', 'itm_group', 'VARCHAR(100) NULL DEFAULT NULL AFTER itm_description'],
		['add', 'zzzzsys_note', 'not_text', 'LONGTEXT NULL DEFAULT NULL AFTER not_content'],
	];

	/** zzzzsys_setup columns nuBuilder adds and fills (nuAlterSystemTables). [column => [definition, value]] */
	public const SETUP_49 = [
		'set_languages_included' => ['VARCHAR(1000) NULL DEFAULT NULL AFTER set_language', '["Afrikaans","Arabic","Armenian","Catalan","Chinese","Czech","Danish","Dutch","French","German","Greek","Hindi","Hungarian","Italian","Japanese","Malay","Norwegian","Polish","Portuguese (Brazil)","Portuguese","Romanian","Russian","Slovak","Spanish","Tamil","Turkish","Vietnamese"]'],
		'set_style' => ['LONGTEXT NULL DEFAULT NULL AFTER set_header', "/* Define your own styles, override styles from nubuilder4.css */\r\n\r\n/*\r\n .nuActionButton {\r\n background-color: #579cb7\r\n}\r\n\r\n*/"],
		'set_include' => ['TEXT NULL DEFAULT NULL AFTER set_header', "// Add external CSS/JS file here\r\n\r\n/*\r\n<link rel=\"stylesheet\" href=\"path_to_css.css\"/>\r\n\r\n<script src=\"path_to_js.js\"></script>\r\n*/"],
	];

	/** nuBuilder 4.9's renames of system procedure codes and html → chart objects (nuAlterSystemTables). [table, SQL] */
	public const UPDATE_49 = [
		['zzzzsys_php', "UPDATE zzzzsys_php SET sph_code = REPLACE(sph_code, 'NUAUTHENTICATION2FA', 'nu_authentication_2fa') WHERE COALESCE(sph_code, '') LIKE '%NUAUTHENTICATION2FA%'"],
		['zzzzsys_php', "UPDATE zzzzsys_php SET sph_code = REPLACE(sph_code, 'NUCHECKPASSWORDPOLICY', 'nu_check_password_policy') WHERE COALESCE(sph_code, '') LIKE '%NUCHECKPASSWORDPOLICY%'"],
		['zzzzsys_php', "UPDATE zzzzsys_php SET sph_code = REPLACE(sph_code, 'NUDEBUGRESULTADDED', 'nu_debug_result_added') WHERE COALESCE(sph_code, '') LIKE '%NUDEBUGRESULTADDED%'"],
		['zzzzsys_php', "UPDATE zzzzsys_php SET sph_code = REPLACE(sph_code, 'NUSENDWELCOMEEMAIL', 'nu_send_welcome_email') WHERE COALESCE(sph_code, '') LIKE '%NUSENDWELCOMEEMAIL%'"],
		['zzzzsys_php', "UPDATE zzzzsys_php SET sph_code = REPLACE(sph_code, 'NUUPLOADFILE', 'nu_upload_file') WHERE COALESCE(sph_code, '') LIKE '%NUUPLOADFILE%'"],
		['zzzzsys_php', "UPDATE zzzzsys_php SET sph_code = 'nu_before_save' WHERE sph_code = 'nuBeforeSave'"],
		['zzzzsys_php', "UPDATE zzzzsys_php SET sph_code = 'nu_after_save' WHERE sph_code = 'nuAfterSave'"],
		['zzzzsys_php', "UPDATE zzzzsys_php SET sph_code = 'nu_before_edit' WHERE sph_code = 'nuBeforeEdit'"],
		['zzzzsys_php', "UPDATE zzzzsys_php SET sph_code = 'nu_before_browse' WHERE sph_code = 'nuBeforeBrowse'"],
		['zzzzsys_php', "UPDATE zzzzsys_php SET sph_code = 'nu_before_delete' WHERE sph_code = 'nuBeforeDelete'"],
		['zzzzsys_php', "UPDATE zzzzsys_php SET sph_code = 'nu_after_delete' WHERE sph_code = 'nuAfterDelete'"],
		['zzzzsys_php', "UPDATE zzzzsys_php SET sph_code = 'nu_startup' WHERE sph_code = 'nuStartup'"],
		['zzzzsys_php', "UPDATE zzzzsys_php SET sph_code = 'nu_check_password_policy' WHERE sph_code = 'nuCheckPasswordPolicy'"],
		['zzzzsys_php', "UPDATE zzzzsys_php SET sph_code = 'nu_invalid_login' WHERE sph_code = 'nuInvalidLogin'"],
		['zzzzsys_php', "UPDATE zzzzsys_php SET sph_code = 'nu_after_update' WHERE sph_code = 'nuAfterUpdate'"],
		['zzzzsys_php', "UPDATE zzzzsys_php SET sph_code = 'nu_send_welcome_email' WHERE sph_code = 'nuSendWelcomeEmail'"],
		['zzzzsys_object', "UPDATE zzzzsys_object SET sob_html_code = REPLACE(sob_html_code, 'procedure: ''NUUPLOADFILE_TEMPLATE''', 'procedure: ''nu_upload_file_template''') WHERE COALESCE(sob_html_code, '') LIKE '%NUUPLOADFILE_TEMPLATE%'"],
		['zzzzsys_object', "UPDATE zzzzsys_object SET sob_html_code = REPLACE(sob_html_code, 'procedure: ''NUUPLOADFILE''', 'procedure: ''nu_upload_file''') WHERE COALESCE(sob_html_code, '') LIKE '%NUUPLOADFILE%'"],
		['zzzzsys_object', "UPDATE zzzzsys_object SET sob_all_type = 'chart' WHERE sob_all_type = 'html' AND COALESCE(sob_html_chart_type, '') <> ''"],
	];

	// ------------------------------------------------------------------ nuconfig.php

	/** nuconfig.php from nuconfig-sample.php with the chosen values (same variables as nuBuilder). */
	public static function buildConfig(array $s): string
	{
		$tpl = (string)file_get_contents(NU_ROOT . '/nuconfig-sample.php');
		$x = static fn($v) => var_export($v, true);
		$db = $s['db'];
		$dbBlock = '$nuConfigDBType = ' . $x($db['type']) . ";\t\t\t\t\t\t\t\t//-- mysql (MySQL, MariaDB), sqlsrv (MSSQL) or sqlite (DBName = the file)\n\n"
			. '$nuConfigDBHost						= ' . $x((string)$db['host']) . ";\n"
			. '$nuConfigDBPort						= ' . ((string)$db['port'] === '' ? '""' : (int)$db['port']) . ";\n"
			. '$nuConfigDBName						= ' . $x((string)$db['name']) . ";\n"
			. '$nuConfigDBUser						= ' . $x((string)$db['user']) . ";\n"
			. '$nuConfigDBPassword					= ' . $x((string)$db['password']) . ";\n"
			. ($db['type'] === 'sqlsrv' ? '$nuConfigDBTrustServerCertificate	= ' . (!empty($db['trust']) ? 'true' : 'false') . ";\n" : '');
		// the line that sets it (not the mention in the header comment – that cut the comment and left the type in it)
		$start = preg_match('/^\$nuConfigDBType\s*=/m', $tpl, $mm, PREG_OFFSET_CAPTURE) ? (int)$mm[0][1] : false;
		$end = strpos($tpl, "}\n", (int)strpos($tpl, '} else {')) + 2;
		if ($start === false || $end <= $start) throw new RuntimeException('nuconfig-sample.php: database block not found');
		$tpl = substr($tpl, 0, $start) . $dbBlock . substr($tpl, $end);
		$set = static function (string $text, string $name, string $literal) {
			$re = '/^([ \t]*)(?:\/\/)?(\$' . preg_quote($name, '/') . '\s*=\s*).*?;/m';
			if (preg_match($re, $text)) return (string)preg_replace($re, '${1}${2}' . str_replace(['\\', '$'], ['\\\\', '\\$'], $literal) . ';', $text, 1);
			return rtrim($text) . "\n\$" . $name . ' = ' . $literal . ";\n";
		};
		$a = $s['admin'];
		$o = $s['opt'];
		$tpl = $set($tpl, 'nuConfigDBGlobeadminUsername', $x((string)$a['user']));
		$tpl = $set($tpl, 'nuConfigDBGlobeadminPassword', $x((string)$a['password']));
		$tpl = $set($tpl, 'nuConfigGlobeadminEmail', $x((string)$a['email']));
		$tpl = $set($tpl, 'nuConfig2FAAdmin', !empty($a['twofa']) ? 'true' : 'false');
		$tpl = $set($tpl, 'nuConfigSecretKey', $x(bin2hex(random_bytes(32))));
		$tpl = $set($tpl, 'nuConfigSessionTimeout', (string)max(5, (int)$o['timeout']));
		$tpl = $set($tpl, 'nuConfigTimezone', $x((string)$o['timezone']));
		$tpl = $set($tpl, 'nuConfigBaseURL', $x((string)$o['base_url']));
		$tpl = $set($tpl, 'nuConfigSharedLogin', !empty($o['shared']) ? 'true' : 'false');
		if ((string)$o['nub_path'] !== '' && rtrim((string)$o['nub_path'], '/\\') !== dirname(NU_ROOT)) $tpl = $set($tpl, 'nuConfigNuBuilderPath', $x((string)$o['nub_path']));
		$tpl = (string)preg_replace('/^\/\/ -> Rename nuconfig-sample\.php to nuconfig\.php\n/m', '// -> Written by the nuBuilder Next installer on ' . date('Y-m-d H:i') . ". Edit as needed.\n", $tpl, 1);
		return $tpl;
	}

	/** Writes nuconfig.php (temporary file → rename → read back). @return bool written */
	public static function writeConfig(string $content): bool
	{
		$path = self::configPath();
		if (!is_writable(dirname($path))) return false;
		$tmp = dirname($path) . '/nuconfig-tmp-' . bin2hex(random_bytes(4)) . '.php';      // .php: the web server runs it instead of showing the passwords
		// checked before it takes the place of the file in use: complete, and PHP that names a database
		if (@file_put_contents($tmp, $content) !== strlen($content) || !self::validConfig($tmp)) { @unlink($tmp); return false; }
		// A new file: 0644 – PHP writes it as the web server's user (e.g. www-data); the FTP / SFTP user must be able to read / download it.
		// Changes by FTP: download, edit, upload – or Admin tools → nuconfig.php.
		// A file that is there keeps its rights: somebody may have closed it for others on purpose.
		$there = is_file($path);
		@chmod($tmp, $there ? (int)@fileperms($path) & 0777 : 0644);
		if ($there && is_writable($path) && (@fileowner($path) !== @fileowner($tmp) || @filegroup($path) !== @filegroup($tmp))) {
			// it belongs to somebody else (FTP user, other group): written into, so that it stays theirs
			$old = (string)@file_get_contents($path);
			$ok = @file_put_contents($path, $content, LOCK_EX) === strlen($content);
			if (!$ok) @file_put_contents($path, $old, LOCK_EX);
			@unlink($tmp);
			if (!$ok) return false;
		} elseif (!@rename($tmp, $path)) { @unlink($tmp); return false; }
		// OPcache (always on from PHP 8.5) would keep serving the old file – e.g. the old globeadmin password right after a reinstall
		if (function_exists('opcache_invalidate')) @opcache_invalidate($path, true);
		return self::validConfig($path);
	}

	/** The file exists and defines a database name (a syntax check without running PHP code twice). */
	public static function validConfig(string $path): bool
	{
		if (!is_file($path)) return false;
		$src = (string)file_get_contents($path);
		try {
			token_get_all($src, TOKEN_PARSE);
		} catch (Throwable) {
			return false;
		}
		return str_contains($src, '$nuConfigDBName');
	}
}
