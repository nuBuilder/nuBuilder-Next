<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * Updating nuBuilder Next from the browser (Admin tools → Update, globeadmin).
 *
 * Every package contains nunext-manifest.json: version, sha256 of every file, files removed in earlier versions ("obsolete")
 * and what changed. Installing a package:
 *   1. check   – zip readable, manifest present, paths safe, checksums correct, version newer (or "reinstall"), folder writable
 *   2. stage   – unpack into a temporary folder (outside the web root)
 *   3. backup  – the current program files + nuBuilder Next's own tables (zzzzsys_nunext_*) into _backup/nunext-<version>-<time>.zip
 *   4. switch  – maintenance mode on; copy the staged files over (each file written next to its target, then renamed);
 *                delete files of the old version that the new one no longer has; OPcache reset
 *   5. finish  – next request, with the new code: database steps (NuMigrate), maintenance mode off, "what's new"
 * A failure while copying puts the backup back automatically. "Rollback" restores the program files of a backup later.
 *
 * Never touched: nuconfig.php, vendor/packs/ (library packs), third_party/ (packs and hand copies of earlier versions), _backup/.
 * vendor/bundled/ (and assets/vendor/, lib/ of earlier versions) are only replaced when a package contains them and never deleted.
 */
final class NuUpdate
{
	/**
	 * nuBuilder's hook nu_after_update (gap analysis B5): the procedure runs once after an update's database steps (update
	 * page, unattended update) – as after nuBuilder's own system update. @return string its error text, '' = ran fine or none there
	 */
	public static function afterUpdateHook(): string
	{
		try {
			NuPhp::reset();
			try { $hash = NuAuth::user() ? NuHash::base() : []; } catch (Throwable) { $hash = []; }
			if (NuProcedure::hook('nu_after_update', $hash)) return '';
			$msg = (string)(NuPhp::$errors[0]['message'] ?? NuPhp::$error);
		} catch (Throwable $e) {
			$msg = $e->getMessage();
		}
		NuLog::write('update_hook_failed', 'zzzzsys_php', 'nu_after_update', ['message' => mb_substr($msg, 0, 500)]);
		return $msg;
	}

	public const MANIFEST = 'nunext-manifest.json';
	private const MAX_FILES = 3000;
	private const MAX_BYTES = 80 * 1024 * 1024;     // unpacked
	private const MAINTENANCE_MINUTES = 15;

	// ------------------------------------------------------------------ paths

	/** Folder for backups and the maintenance flag: $nuConfigBackupPath or <nuBuilder Next>/_backup (blocked for the web). */
	public static function backupDir(): string
	{
		$cfg = trim((string)nu_cfg('nuConfigBackupPath'));
		$dir = rtrim($cfg !== '' ? $cfg : NU_ROOT . '/_backup', '/\\');
		NuSecurity::protectDir($dir);                        // deny-all .htaccess (Apache 2.2 and 2.4) + empty index.html
		return $dir;
	}

	/**
	 * Public Ed25519 key of the nuBuilder Next releases. dev/release.py signs signedPayload() of the manifest with the
	 * matching private key (kept outside the project); inspect() checks it. Unsigned packages can still be installed (warning).
	 */
	public const SIGN_PUBLIC = 'LiYkLwQop/lalch3M/Kk07lL2MdPQxTI2lPJKELpsLk=';

	/** What a release signature covers: the version and every file with its SHA-256 and size (the files are checked against these). */
	public static function signedPayload(array $manifest): string
	{
		$files = (array)($manifest['files'] ?? []);
		ksort($files, SORT_STRING);
		$lines = [];
		foreach ($files as $rel => $f) $lines[] = $rel . ' ' . ($f['sha256'] ?? '') . ' ' . (int)($f['size'] ?? 0);
		return 'nunext-release|' . (string)($manifest['version'] ?? '') . '|' . hash('sha256', implode("\n", $lines));
	}

	/** 'valid' | 'invalid' | 'unsigned' | 'unchecked' (no libsodium). */
	public static function signatureState(array $manifest): string
	{
		$sig = (string)($manifest['signature'] ?? '');
		if ($sig === '') return 'unsigned';
		if (!function_exists('sodium_crypto_sign_verify_detached')) return 'unchecked';
		$raw = base64_decode($sig, true);
		$key = base64_decode(self::SIGN_PUBLIC, true);
		if ($raw === false || $key === false || strlen($raw) !== SODIUM_CRYPTO_SIGN_BYTES) return 'invalid';
		return sodium_crypto_sign_verify_detached($raw, self::signedPayload($manifest), $key) ? 'valid' : 'invalid';
	}

	/** Paths an update may never write or delete. */
	public static function isProtected(string $rel): bool
	{
		return $rel === 'nuconfig.php' || str_starts_with($rel, NU_PACKS . '/') || str_starts_with($rel, 'third_party/') || str_starts_with($rel, '_backup/')
			|| str_starts_with($rel, '_update/') || str_starts_with($rel, '_install/') || str_starts_with($rel, '_libsrc/') || str_starts_with($rel, 'temp/')
			|| $rel === 'install.allow'
			|| (str_starts_with($rel, 'custom/') && !self::shippedCustom($rel))
			|| (str_starts_with($rel, 'plugins/') && !in_array($rel, ['plugins/.htaccess', 'plugins/index.html', 'plugins/README.md'], true));   // plugins of the installation
	}

	/**
	 * Page forms: of custom/ only these files come with nuBuilder Next – the rest (custom/pages/<form code>/, custom/lib/) belongs
	 * to the installation and is never written, deleted or restored by an update. Built-in pages (File Manager) live in apps/ (NuPage::BUILTIN).
	 */
	public static function shippedCustom(string $rel): bool
	{
		return in_array($rel, ['custom/.htaccess', 'custom/PAGE_GUIDE.md'], true) || str_starts_with($rel, 'custom/pages/_template/');
	}

	/** Files of the installation's own pages (custom/ without the shipped files) – for "Include custom pages" in a backup. */
	public static function customFiles(): array
	{
		$out = [];
		$dirs = [NU_ROOT . '/custom' => 'custom/'];
		$pages = class_exists('NuPage') ? NuPage::dir() : NU_ROOT . '/custom/pages';
		if (realpath($pages) !== false && !str_starts_with((string)realpath($pages), (string)realpath(NU_ROOT . '/custom'))) $dirs[$pages] = 'custom/pages/';   // $nuConfigCustomPagesDir outside
		foreach ($dirs as $dir => $prefix) {
			if (!is_dir($dir)) continue;
			$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
			foreach ($it as $f) {
				if (!$f->isFile()) continue;
				$rel = $prefix . substr(str_replace('\\', '/', $f->getPathname()), strlen(rtrim(str_replace('\\', '/', $dir), '/')) + 1);
				if (!self::shippedCustom($rel)) $out[$rel] = $f->getPathname();
			}
		}
		ksort($out);
		return $out;
	}

	/**
	 * Libraries: replaced when a package brings them, never deleted. vendor/bundled/; assets/vendor/ (the place before) and
	 * lib/ stay untouched on installations of earlier versions (removed by a later version, when the upgrade baseline moves).
	 */
	public static function isLibrary(string $rel): bool
	{
		return str_starts_with($rel, NU_VENDOR . '/') || str_starts_with($rel, 'assets/vendor/') || str_starts_with($rel, 'lib/');
	}

	private static function safePath(string $rel): bool
	{
		return $rel !== '' && !str_contains($rel, '..') && !str_starts_with($rel, '/') && !str_contains($rel, '\\') && !str_contains($rel, ':')
			&& preg_match('#^[A-Za-z0-9._\-/]+$#', $rel) === 1 && !preg_match('#(^|/)\.(?!htaccess$)#', $rel);
	}

	/** The manifest of the installed version, or null (versions before 0.8.0 have none). */
	public static function installedManifest(): ?array
	{
		static $cache = null, $mtime = null;                     // the update page decoded the ~600-entry file 2–3 times per request
		$f = NU_ROOT . '/' . self::MANIFEST;
		$t = is_file($f) ? (int)filemtime($f) : 0;
		if ($mtime === $t && $t > 0) return $cache;
		$m = $t > 0 ? json_decode((string)file_get_contents($f), true) : null;
		$mtime = $t;
		return $cache = is_array($m) && isset($m['files']) ? $m : null;
	}

	// ------------------------------------------------------------------ maintenance mode

	private static function flagFile(): string
	{
		return self::backupDir() . '/maintenance.json';
	}

	/** Active maintenance flag (it expires by itself after 15 minutes, so a broken update never locks users out for good). */
	public static function maintenance(): ?array
	{
		$f = NU_ROOT . '/_backup/maintenance.json';
		$cfg = trim((string)nu_cfg('nuConfigBackupPath'));
		if ($cfg !== '') $f = rtrim($cfg, '/\\') . '/maintenance.json';
		if (!is_file($f)) return null;
		$d = json_decode((string)@file_get_contents($f), true);
		if (is_array($d) && !empty($d['hold'])) return $d;       // a database step failed: until it succeeds or the globeadmin ends it
		if (!is_array($d) || (int)($d['until'] ?? 0) < time()) { @unlink($f); return null; }
		// an update that is complete (new code running, its manifest written last) but whose "finish" step did not run – e.g. the
		// update logged the globeadmin out and the session lost it: end maintenance mode instead of waiting for the time-out – once the
		// database steps of the new version are done
		if (preg_match('/^update .* → (\S+)$/u', (string)($d['reason'] ?? ''), $m) && $m[1] === NU_VERSION
			&& (string)(self::installedManifest()['version'] ?? '') === NU_VERSION && !NuMigrate::pending()) {
			@unlink($f);
			return null;
		}
		return $d;
	}

	public static function maintenanceOn(string $reason): void
	{
		file_put_contents(self::flagFile(), json_encode(['since' => time(), 'until' => time() + self::MAINTENANCE_MINUTES * 60, 'reason' => $reason,
			'by' => (string)(NuAuth::currentRaw()['login'] ?? '')]));
	}

	/** Ends maintenance mode – not while a database step of an update has failed, except $force (the button of the update page). */
	public static function maintenanceOff(bool $force = false): void
	{
		if ($force || empty(self::flag()['hold'])) @unlink(self::flagFile());
	}

	/** @return array<string, mixed> the flag as it is in the file, [] = none */
	private static function flag(): array
	{
		$f = self::flagFile();
		$d = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
		return is_array($d) ? $d : [];
	}

	/**
	 * A database step failed (NuMigrate::run): new code would work on old tables, so maintenance mode stays on until the steps are
	 * through. Only when it is on ($start false) – a failed step outside an update is logged, nobody is locked out for it.
	 */
	public static function hold(string $step, string $error, bool $start = false): void
	{
		$d = self::flag();
		if (!$d && !$start) return;
		file_put_contents(self::flagFile(), json_encode(['hold' => true, 'step' => $step, 'error' => mb_substr($error, 0, 1000)] + $d
			+ ['since' => time(), 'until' => time() + self::MAINTENANCE_MINUTES * 60, 'reason' => 'update', 'by' => ''], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
	}

	/** All database steps are through: a hold ends with them. */
	public static function release(): void
	{
		if (!empty(self::flag()['hold'])) @unlink(self::flagFile());
	}

	// ------------------------------------------------------------------ checks

	/** php.ini size ("2M", "1G", "512K", "-1") in bytes; 0 = no limit. */
	public static function iniBytes(string $key): int
	{
		$v = trim((string)nu_ini_get($key));
		if ($v === '' || $v === '-1' || $v === '0') return 0;
		$n = (int)$v;
		return match (strtoupper(substr($v, -1))) { 'G' => $n * 1073741824, 'M' => $n * 1048576, 'K' => $n * 1024, default => $n };
	}

	/**
	 * nuBuilder's setting $nuConfigEnableDatabaseUpdate (nuconfig.php, or zzzzsys_config with $nuConfigSettingsFromDB): set to
	 * false, updates are not allowed – no upload / install of a package, no rollback, no "Apply" of the database structure
	 *. Not set or true = allowed. Backups, downloads and the automatic database steps of the installed version stay.
	 */
	public static function enabled(): bool
	{
		$v = nu_cfg('nuConfigEnableDatabaseUpdate');
		if ($v === null || $v === '') return true;
		if (is_bool($v)) return $v;
		return !in_array(strtolower(trim((string)$v)), ['false', '0', 'no', 'off'], true);
	}

	/** Largest file PHP accepts in an upload (the smaller of upload_max_filesize and post_max_size), 0 = no limit. */
	public static function uploadLimit(): int
	{
		$l = array_filter([self::iniBytes('upload_max_filesize'), self::iniBytes('post_max_size')]);
		return $l ? min($l) : 0;
	}

	/** Upload limits as shown to the user: "upload_max_filesize 2M · post_max_size 8M". */
	public static function uploadLimitText(): string
	{
		return 'upload_max_filesize ' . nu_ini_get('upload_max_filesize') . ' · post_max_size ' . nu_ini_get('post_max_size');
	}

	/** The account PHP runs as (e.g. www-data) – for the "Folder writable" help; '' when unknown. */
	public static function phpUser(): string
	{
		if (function_exists('posix_geteuid') && function_exists('posix_getpwuid')) {
			$u = @posix_getpwuid(posix_geteuid());
			if (is_array($u) && !empty($u['name'])) return (string)$u['name'];
		}
		return function_exists('get_current_user') ? (string)(get_current_user() ?: '') : '';
	}

	/** Help for a red "Folder writable": why, and how to fix it by SSH or with the SFTP client. */
	public static function writableHelp(): string
	{
		$u = self::phpUser() ?: 'www-data';
		return t('upd_req_writable_help', $u, NU_ROOT);
	}

	/**
	 * Folders an update writes into: those of all files of the manifest (every file is replaced by a new one next to it, also an unchanged
	 * one), for a new folder the nearest one that exists. @return list<string> relative to the installation, '' = its root
	 */
	public static function targetDirs(array $manifest, string $root = NU_ROOT): array
	{
		$dirs = ['' => true];
		foreach (array_keys((array)($manifest['files'] ?? [])) as $rel) {
			$d = dirname((string)$rel);
			while ($d !== '.' && $d !== '' && !is_dir($root . '/' . $d)) $d = dirname($d);
			$dirs[$d === '.' ? '' : $d] = true;
		}
		return array_map('strval', array_keys($dirs));
	}

	/** Folders an update cannot write into (without $manifest: judged by the files of the installed version); a folder inside a listed one is left out. */
	public static function notWritable(?array $manifest = null): array
	{
		$bad = array_values(array_filter(self::targetDirs($manifest ?? self::installedManifest() ?? []), static fn($d) => !is_writable(NU_ROOT . '/' . $d)));
		return self::topDirs($bad);
	}

	/** Leaves out folders that lie inside another one of the list. */
	public static function topDirs(array $dirs): array
	{
		return array_values(array_filter($dirs, static function (string $d) use ($dirs): bool {
			foreach ($dirs as $p) if ($p !== $d && ($p === '' || str_starts_with($d, $p . '/'))) return false;
			return true;
		}));
	}

	/** The folders of notWritable() as text, at most ten. */
	private static function dirsText(array $dirs): string
	{
		$names = array_map(static fn($d) => $d === '' ? '/' : $d, $dirs);
		return implode(', ', array_slice($names, 0, 10)) . (count($names) > 10 ? ' … (' . count($names) . ')' : '');
	}

	/** Stops an update that would fail while copying – before a backup is made or anything is changed. */
	public static function requireWritable(array $manifest): void
	{
		$bad = self::notWritable($manifest);
		if ($bad) throw new RuntimeException(t('upd_err_dirs', self::dirsText($bad), self::phpUser() ?: 'www-data', NU_ROOT));
	}

	/** Server requirements: [label, ok, detail]. $manifest: the package to install (its folders are checked too). */
	public static function requirements(?array $manifest = null): array
	{
		$notWritable = self::notWritable($manifest);
		$free = function_exists('disk_free_space') ? @disk_free_space(NU_ROOT) : false;   // may be disabled (disable_functions)
		$bdir = self::backupDir();
		return [
			['PHP ≥ ' . NU_PHP_MIN, version_compare(PHP_VERSION, NU_PHP_MIN, '>='), PHP_VERSION],
			['ZipArchive', class_exists('ZipArchive'), class_exists('ZipArchive') ? 'ok' : t('upd_req_zip')],
			[t('upd_req_writable'), !$notWritable, $notWritable ? self::dirsText($notWritable) : 'ok'],
			[t('upd_req_backup'), is_dir($bdir) && is_writable($bdir), $bdir],
			[t('upd_req_space'), $free === false || $free > 50 * 1024 * 1024, $free === false ? '?' : self::spaceText((float)$free)],
			// packages are about 2 MB; PHP's default upload_max_filesize is 2M – below 16 MB the upload may fail (not a blocker: the
			// check passes once a package was uploaded)
			[t('upd_req_upload'), self::uploadLimit() === 0 || self::uploadLimit() >= 16 * 1048576 || isset($_GET['check']), self::uploadLimitText()
				. (self::uploadLimit() !== 0 && self::uploadLimit() < 16 * 1048576 ? ' – ' . t('upd_req_upload_low') : '')],
			['OPcache', true, function_exists('opcache_get_status') && @opcache_get_status(false) ? (nu_ini_get('opcache.validate_timestamps') === '0' ? t('upd_req_opcache_reset') : 'ok') : t('upd_req_opcache_off')],
		];
	}

	/** Free disk space for the requirements: "1.8 TB free of 1.9 TB (92 %)" – GB / TB instead of thousands of MB. */
	private static function spaceText(float $free): string
	{
		$total = function_exists('disk_total_space') ? @disk_total_space(NU_ROOT) : false;   // hosts may disable it
		$f = NuFile::size((int)$free);
		if (!$total || $total <= 0) return $f;
		return t('upd_req_space_of', $f, NuFile::size((int)$total), (int)round($free / $total * 100));
	}

	/**
	 * Packages put into <nuBuilder Next>/_update/ by FTP: installed from there instead of an upload (big packages, upload
	 * limits). The folder is never part of a package nor touched by an update (isProtected), the web is kept out (deny-all .htaccess).
	 */
	public static function folderDir(): string
	{
		$dir = NU_ROOT . '/_update';
		NuSecurity::protectDir($dir);
		return $dir;
	}

	/** Allowed file name of a package in the folder (no path, no hidden file). */
	public static function folderName(string $name): bool
	{
		return (bool)preg_match('/^[A-Za-z0-9][A-Za-z0-9 ._()+\-]{0,150}\.zip$/i', $name) && basename($name) === $name;
	}

	/**
	 * The zips of the folder, newest version first: name, size, time, version, signature ('valid' | 'unsigned' | 'invalid' | 'unchecked'
	 * | '' = no nuBuilder Next package), ok (installable from the folder: a package with a valid signature).
	 * @return list<array{name: string, size: int, time: int, version: string, signature: string, ok: bool}>
	 */
	public static function folderPackages(): array
	{
		$dir = self::folderDir();
		$out = [];
		foreach (glob($dir . '/*.zip') ?: [] as $f) {
			$name = basename($f);
			if (!self::folderName($name) || !is_file($f) || str_starts_with($name, 'nunext-lib-')
				|| str_starts_with($name, 'dbreset-')) continue;   // dbreset-*: uploads of Reset database     // library packs: NuLibs
			$p = ['name' => $name, 'size' => (int)@filesize($f), 'time' => (int)@filemtime($f), 'version' => '', 'signature' => '', 'ok' => false];
			if (class_exists('ZipArchive')) {
				$z = new ZipArchive();
				if ($z->open($f) === true) {
					$prefix = self::packagePrefix($z);
					$m = $prefix !== null ? json_decode((string)$z->getFromName($prefix . self::MANIFEST), true) : null;
					$z->close();
					if (is_array($m) && ($m['product'] ?? '') === 'nuNext' && isset($m['version'])) {
						$p['version'] = (string)$m['version'];
						$p['signature'] = self::signatureState($m);
						$p['ok'] = $p['signature'] === 'valid';
					}
				}
			}
			$out[] = $p;
		}
		usort($out, static fn($a, $b) => version_compare($b['version'] ?: '0', $a['version'] ?: '0') ?: strcmp($a['name'], $b['name']));
		return $out;
	}

	/**
	 * Folder of the package inside a zip: '' (manifest at the top), 'nunext/' (nunext.zip), or the ONE top folder of a GitHub archive
	 * (nuBuilder-Next-main/ of …/archive/refs/heads/main.zip) when the manifest is directly in it – null when none.
	 * The archive's other files (dev/, notes, tests) are never copied: install takes only the files the signed manifest lists.
	 */
	public static function packagePrefix(ZipArchive $z): ?string
	{
		if ($z->locateName(self::MANIFEST) !== false) return '';
		if ($z->locateName('nunext/' . self::MANIFEST) !== false) return 'nunext/';
		$top = null;
		for ($i = 0; $i < $z->numFiles; $i++) {
			$n = str_replace('\\', '/', (string)$z->getNameIndex($i));
			$first = explode('/', $n, 2)[0] . '/';
			if (!str_contains($n, '/') || $first === '/' || $first === '../') return null;   // a file at the top: not one folder
			if ($top === null) $top = $first;
			elseif ($first !== $top) return null;
		}
		return $top !== null && preg_match('~^[A-Za-z0-9._-]{1,100}/$~', $top) && $z->locateName($top . self::MANIFEST) !== false ? $top : null;
	}

	/** Reads and checks a package. @return array{ok: bool, errors: string[], version: string, manifest: array, prefix: string} */
	public static function inspect(string $zipFile): array
	{
		$out = ['ok' => false, 'errors' => [], 'version' => '', 'manifest' => [], 'prefix' => ''];
		if (!class_exists('ZipArchive')) { $out['errors'][] = t('upd_req_zip'); return $out; }
		$z = new ZipArchive();
		if ($z->open($zipFile) !== true) { $out['errors'][] = t('upd_err_zip'); return $out; }
		try {
			$prefix = self::packagePrefix($z);
			if ($prefix === null) { $out['errors'][] = t('upd_err_manifest'); return $out; }
			$m = json_decode((string)$z->getFromName($prefix . self::MANIFEST), true);
			if (!is_array($m) || !isset($m['version'], $m['files']) || !is_array($m['files']) || ($m['product'] ?? '') !== 'nuNext') { $out['errors'][] = t('upd_err_manifest'); return $out; }
			if (count($m['files']) > self::MAX_FILES) { $out['errors'][] = t('upd_err_size'); return $out; }
			$bytes = 0;
			foreach ($m['files'] as $rel => $info) {
				$rel = (string)$rel;
				if (!self::safePath($rel)) { $out['errors'][] = t('upd_err_path', $rel); continue; }
				if (self::isProtected($rel)) { $out['errors'][] = t('upd_err_protected', $rel); continue; }
				$st = $z->statName($prefix . $rel);
				if ($st === false) { $out['errors'][] = t('upd_err_missing', $rel); continue; }
				$bytes += (int)$st['size'];
				if (!preg_match('/^[a-f0-9]{64}$/', (string)($info['sha256'] ?? ''))) $out['errors'][] = t('upd_err_manifest');
			}
			if ($bytes > self::MAX_BYTES) $out['errors'][] = t('upd_err_size');
			foreach (['index.php', 'core/nuapp.php'] as $must) if (!isset($m['files'][$must])) $out['errors'][] = t('upd_err_missing', $must);
			if (version_compare(PHP_VERSION, (string)($m['requires']['php'] ?? NU_PHP_MIN), '<')) $out['errors'][] = t('upd_err_php', (string)($m['requires']['php'] ?? NU_PHP_MIN));
			$out['signature'] = self::signatureState($m);
			if ($out['signature'] === 'invalid') $out['errors'][] = t('upd_err_signature');
			$out['errors'] = array_values(array_unique($out['errors']));
			$out['ok'] = !$out['errors'];
			$out['version'] = (string)$m['version'];
			$out['manifest'] = $m;
			$out['prefix'] = $prefix;
		} finally {
			$z->close();
		}
		return $out;
	}

	// ------------------------------------------------------------------ install

	/**
	 * Installs a checked package. Returns the backup file name. The database steps run on the next request (new code).
	 * @throws RuntimeException with a readable message; files are restored from the backup when copying failed half-way
	 */
	public static function install(string $zipFile, array $info, string $sqlScope = 'none', bool $withoutLogs = true, bool $withPages = false, bool $strict = false): string
	{
		nu_time_limit($sqlScope === 'none' ? 300 : 0);
		$m = $info['manifest'];
		self::requireWritable($m);
		$stage = self::stage($zipFile, $info);
		try {
			$backup = $strict && $sqlScope !== 'none' ? self::safetyBackup('update to ' . $m['version'], $sqlScope, 'dbr_err_backup')    // the database is deleted next
				: self::backup('update to ' . $m['version'], $sqlScope, $withoutLogs, $withPages);
			self::checkBackup(self::backupDir() . '/' . $backup);          // the way back must be there before the first file is replaced
			self::maintenanceOn('update ' . NU_VERSION . ' → ' . $m['version']);
			$old = self::installedManifest();
			try {
				foreach ($m['files'] as $rel => $_) self::put($stage . '/' . $rel, (string)$rel);
				self::removeObsolete($old, $m);
				file_put_contents($stage . '/' . self::MANIFEST, json_encode($m, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
				self::put($stage . '/' . self::MANIFEST, self::MANIFEST);   // last: from now on this is the installed version
			} catch (Throwable $e) {
				try {
					self::restoreFiles(self::backupDir() . '/' . $backup, $m);
				} catch (Throwable $e2) {                  // old and new files are mixed: maintenance mode stays on until it expires
					throw new RuntimeException(t('upd_err_copy', $e->getMessage()) . ' ' . t('upd_restore_failed', $e2->getMessage(), $backup), 0, $e2);
				}
				self::maintenanceOff();
				throw new RuntimeException(t('upd_err_copy', $e->getMessage()) . ' ' . t('upd_restored'), 0, $e);
			}
			self::resetCaches();
			$_SESSION[NuSess::UPDATE] = ['from' => NU_VERSION, 'to' => (string)$m['version'], 'backup' => $backup, 'changes' => $m['changes'] ?? []];
			NuLog::write('nunext_update', '', '', ['from' => NU_VERSION, 'to' => $m['version'], 'backup' => $backup]);
			try { self::autoCleanup(); } catch (Throwable $e) { error_log('nuBuilder Next backup clean-up: ' . $e->getMessage()); }   // never stops the update
			return $backup;
		} finally {
			self::rmTree($stage);
		}
	}

	/** Unpacks the manifest's files into a temporary folder and checks every checksum. */
	private static function stage(string $zipFile, array $info): string
	{
		$stage = rtrim(sys_get_temp_dir(), '/\\') . '/nunext-update-' . bin2hex(random_bytes(6));
		if (!@mkdir($stage, 0700, true)) throw new RuntimeException(t('upd_err_stage'));
		$z = new ZipArchive();
		if ($z->open($zipFile) !== true) throw new RuntimeException(t('upd_err_zip'));
		try {
			foreach ($info['manifest']['files'] as $rel => $f) {
				$data = $z->getFromName($info['prefix'] . $rel);
				if ($data === false || !hash_equals((string)$f['sha256'], hash('sha256', $data))) throw new RuntimeException(t('upd_err_checksum', (string)$rel));
				$files = $info['manifest']['files'];                          // a source map comment whose map is not delivered
				if (($x = NuLibs::stripSourceMap((string)$rel, $data, static fn($r) => isset($files[$r]))) !== null) $data = $x;
				$dest = $stage . '/' . $rel;
				if (!is_dir(dirname($dest))) @mkdir(dirname($dest), 0700, true);
				if (@file_put_contents($dest, $data) !== strlen($data)) throw new RuntimeException(t('upd_err_stage'));      // disk full …
			}
		} catch (Throwable $e) {
			self::rmTree($stage);
			throw $e;
		} finally {
			$z->close();
		}
		return $stage;
	}

	/** Writes one file: next to the target first, then renamed over it (a reader never sees half a file). */
	private static function put(string $src, string $rel): void
	{
		$dest = NU_ROOT . '/' . $rel;
		if (!is_dir(dirname($dest)) && !@mkdir(dirname($dest), 0775, true)) throw new RuntimeException(t('upd_err_write', $rel));
		$tmp = $dest . '.nunew';
		if (@copy($src, $tmp) === false || @filesize($tmp) !== @filesize($src)) { @unlink($tmp); throw new RuntimeException(t('upd_err_write', $rel)); }
		if (!@rename($tmp, $dest)) {                     // Windows: rename does not replace
			@unlink($dest);
			if (!@rename($tmp, $dest)) { @unlink($tmp); throw new RuntimeException(t('upd_err_write', $rel)); }
		}
	}

	/** Files of the old version that the new one does not have, plus names removed in earlier versions. */
	private static function removeObsolete(?array $old, array $new): array
	{
		$gone = [];
		$candidates = array_merge($old ? array_keys($old['files']) : [], (array)($new['obsolete'] ?? []));
		foreach (array_unique($candidates) as $rel) {
			$rel = (string)$rel;
			if (isset($new['files'][$rel]) || !self::safePath($rel) || self::isProtected($rel) || self::isLibrary($rel)) continue;
			$f = NU_ROOT . '/' . $rel;
			if (is_file($f) && @unlink($f)) $gone[] = $rel;
		}
		return $gone;
	}

	public static function resetCaches(): void
	{
		if (function_exists('opcache_reset')) @opcache_reset();
		clearstatcache(true);
	}

	// ------------------------------------------------------------------ backups

	/** Program files (what an update may change) – from the manifest, or the known folders for versions without one. */
	public static function programFiles(): array
	{
		$files = [];
		$m = self::installedManifest();
		if ($m) foreach (array_keys($m['files']) as $rel) if (is_file(NU_ROOT . '/' . $rel)) $files[] = (string)$rel;
		foreach (['core', 'pages', 'assets/js', 'assets/css', 'lang', 'docs', 'install'] as $dir) {
			if (!is_dir(NU_ROOT . '/' . $dir)) continue;
			$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(NU_ROOT . '/' . $dir, FilesystemIterator::SKIP_DOTS));
			foreach ($it as $f) {
				$rel = substr(str_replace('\\', '/', $f->getPathname()), strlen(NU_ROOT) + 1);
				if ($f->isFile() && !self::isProtected($rel) && !self::isLibrary($rel)) $files[] = $rel;
			}
		}
		foreach (['index.php', 'api.php', 'nucron.php', '.htaccess', 'nuconfig-sample.php', 'README.md', 'CHANGELOG.md', 'LICENSE', 'TODO.md', self::MANIFEST,
			'docs/.htaccess'] as $f) if (is_file(NU_ROOT . '/' . $f)) $files[] = $f;
		$files = array_values(array_unique($files));
		sort($files);
		return $files;
	}

	/** Result of the database part of the last backup() (null: none) – for the message after "Back up now". */
	public static ?array $lastSql = null;

	public const KEEP_SQL_SETTING = 'backup_keep_sql';
	public const KEEP_SQL_DEFAULT = 5;
	private const RUNNING = '.backup-running.json';

	/**
	 * Backup zip: program files + nuBuilder Next's tables (JSON) and, optionally, an SQL dump (db/database.sql.gz, see core/nusqldump.php):
	 * $sqlScope 'none' | 'nubuilder' (all zzzzsys_* tables) | 'nunext' (nuBuilder Next's tables) | 'all' (the whole database);
	 * $withoutLogs leaves out the rows of log tables.
	 * Never two at the same time (lock); while it runs a marker file says so – if the server stops the script (time limit), the next
	 * page view reports it (interrupted()). Returns the file name inside backupDir().
	 */
	public static function backup(string $reason, string $sqlScope = 'none', bool $withoutLogs = true, bool $withPages = false): string
	{
		$dir = self::backupDir();
		$lock = @fopen($dir . '/.backup.lock', 'c');
		if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) { fclose($lock); throw new RuntimeException(t('upd_backup_busy')); }
		self::$lastSql = null;
		// a long random part: even where the web server ignores .htaccess (nginx), the name cannot be guessed
		$name = 'nunext-' . NU_VERSION . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(8)) . '.zip';
		$path = $dir . '/' . $name;
		$tmp = '';
		$tmpJson = [];
		try {
			self::loadDump();   // NuSqlDump::LOG_TABLES for the JSON copies
			$withSql = in_array($sqlScope, ['nubuilder', 'nunext', 'all'], true) && self::loadDump() && NuSqlDump::available();
			// enough free space? – a backup that fills the disk can break the database server too; unknown space = no check
			if (self::loadDump() && ($p = NuSqlDump::spaceProblem($dir, NuSqlDump::backupNeed($withSql ? $sqlScope : 'none', $withoutLogs)))) throw new RuntimeException($p);
			@file_put_contents($dir . '/' . self::RUNNING, json_encode(['name' => $name, 'since' => time(), 'reason' => $reason, 'sql' => $withSql ? $sqlScope : 'none']));
			$sql = null;
			if ($withSql) {
				nu_time_limit(0);
				nu_ignore_abort();
				$tmp = $dir . '/.' . $name . '.sql.gz.tmp';
				$sql = NuSqlDump::write($tmp, $sqlScope, $withoutLogs);
			}
			$z = new ZipArchive();
			if ($z->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) throw new RuntimeException(t('upd_err_backup'));
			$files = self::programFiles();
			foreach ($files as $rel) $z->addFile(NU_ROOT . '/' . $rel, 'files/' . $rel);
			// "Include custom pages": the installation's page folders as a copy (custom/…) – never restored by a rollback
			$pages = [];
			if ($withPages) foreach (self::customFiles() as $rel => $abs) { $z->addFile($abs, 'custom/' . substr($rel, 7)); $pages[] = $rel; }
			$tables = [];
			$tableErrors = [];
			$db = nu_db();
			foreach ($db->type === 'sqlite' ? [] : self::nunextTables() as $t) {
				// rows streamed into a temp file next to the backup (a forum report): $db->all() + one json_encode of a large table
				// (the log) ran out of memory whatever memory_limit said. Without logs: the log table's rows are left out, as in the SQL dump.
				$tf = $dir . '/.' . $name . '.' . $t . '.json.tmp';
				try {
					self::tableJson($db, $t, $tf, $withoutLogs && in_array($t, NuSqlDump::LOG_TABLES, true));
					$z->addFile($tf, 'db/' . $t . '.json');
					$tmpJson[] = $tf;
					$tables[] = $t;
				} catch (Throwable $e) {
					if (is_file($tf)) @unlink($tf);
					$tableErrors[$t] = $e->getMessage();
					error_log('nuBuilder Next backup: table ' . $t . ' left out – ' . $e->getMessage());
				}
			}
			if ($sql !== null && is_file($tmp)) {
				$z->addFile($tmp, self::SQL_ENTRY);
				$z->setCompressionName(self::SQL_ENTRY, ZipArchive::CM_STORE);   // already gzip
			}
			// SQLite: also a copy of the database file (the tables of the scope), restored without reading SQL
			if ($sql !== null && $db->type === 'sqlite' && !empty($sql['complete'])) {
				$fileCopy = $dir . '/.' . $name . '.sqlite.tmp';
				try {
					NuSqlDump::copyFile($fileCopy, $sqlScope, $withoutLogs);
					$sql['missing'] = [];                                     // the file has everything
					$z->addFile($fileCopy, self::DB_FILE_ENTRY);
					$tmpJson[] = $fileCopy;
					$sql['file'] = (int)filesize($fileCopy);
					$sql['file_counts'] = NuSqlDump::fileCounts($fileCopy);   // the copy is made after the dump: its own numbers
				} catch (Throwable $e) {
					if (is_file($fileCopy)) @unlink($fileCopy);
					error_log('nuBuilder Next backup: SQLite file copy left out – ' . $e->getMessage());
				}
			}
			$z->addFromString('backup.json', json_encode(['product' => 'nuNext', 'version' => NU_VERSION, 'created' => date('c'), 'reason' => $reason,
				'by' => (string)(NuAuth::currentRaw()['login'] ?? ''), 'files' => $files, 'tables' => $tables, 'table_errors' => (object)$tableErrors, 'sql' => $sql, 'custom' => $pages],
					JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
			if (!$z->close()) throw new RuntimeException(t('upd_err_backup'));
			@chmod($path, 0600);
			self::$lastSql = $sql;
		} finally {
			if ($tmp !== '' && is_file($tmp)) @unlink($tmp);
			foreach ($tmpJson as $tf) if (is_file($tf)) @unlink($tf);   // only after the zip is closed (addFile reads them then)
			@unlink($dir . '/' . self::RUNNING);
			if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
		}
		if (self::$lastSql !== null) self::pruneSql();
		return $name;
	}

	/**
	 * A backup before something is deleted: only when its database part can really be put back – complete, in the zip, with its end line.
	 * Else an error (text $errKey with the reason), and the caller has changed nothing yet. @return string the backup's name
	 */
	public static function safetyBackup(string $reason, string $scope, string $errKey): string
	{
		$name = self::backup($reason, $scope, false);
		$why = '';
		if (self::$lastSql === null) $why = '–';
		elseif (empty(self::$lastSql['complete'])) $why = (string)(self::$lastSql['error'] ?? '') ?: '?';
		else {
			$tmp = '';
			try {
				$tmp = NuSqlDump::extract(self::backupDir() . '/' . $name);
				if (!NuSqlDump::complete($tmp)) $why = '?';
			} catch (Throwable $e) {
				$why = $e->getMessage();
			} finally {
				if ($tmp !== '') @unlink($tmp);
			}
		}
		if ($why !== '') throw new RuntimeException(t($errKey, $why . ' (' . $name . ')'));
		return $name;
	}

	/**
	 * One table as a JSON array in $file, row by row: unbuffered on MySQL, so neither the result set nor the JSON text is
	 * held in memory; $empty = only "[]" (rows left out). A row that cannot be encoded fails the table (no silent half rows).
	 */
	public static function tableJson(NuDB $db, string $table, string $file, bool $empty = false): int
	{
		$fp = @fopen($file, 'wb');
		if (!$fp) throw new RuntimeException(t('upd_err_backup'));
		$n = 0;
		$pdo = $db->pdo();
		$buffered = null;
		try {
			fwrite($fp, '[');
			if (!$empty) {
				if ($db->type === 'mysql') { try { $buffered = $pdo->getAttribute(nu_pdo_mysql_buffered()); $pdo->setAttribute(nu_pdo_mysql_buffered(), false); } catch (Throwable) { $buffered = null; } }
				$st = $db->run('SELECT * FROM ' . NuDB::ident($table));
				try {
					while (($row = $st->fetch(PDO::FETCH_ASSOC)) !== false) {
						$j = json_encode($row, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
						if (fwrite($fp, ($n ? ",\n" : "\n") . $j) === false) throw new RuntimeException(t('upd_err_backup'));
						$n++;
					}
				} finally {
					$st->closeCursor();
				}
			}
			if (fwrite($fp, $n ? "\n]" : ']') === false) throw new RuntimeException(t('upd_err_backup'));
		} finally {
			fclose($fp);
			if ($buffered !== null) { try { $pdo->setAttribute(nu_pdo_mysql_buffered(), $buffered); } catch (Throwable $ig) { nu_ignored($ig); } }
		}
		return $n;
	}

	public const SQL_ENTRY = 'db/database.sql.gz';
	/** SQLite: copy of the database file next to the dump. */
	public const DB_FILE_ENTRY = 'db/database.sqlite';

	public static function loadDump(): bool
	{
		require_once NU_ROOT . '/core/nuappcloner.php';
		require_once NU_ROOT . '/core/nusqldump.php';
		return true;
	}

	/**
	 * A backup that did not finish (the server stopped the script – time limit, memory): its marker is still there although no backup
	 * runs. Reported once; the marker and the half-written dump are removed. @return ?array{since: int, reason: string, sql: string}
	 */
	public static function interrupted(): ?array
	{
		$dir = self::backupDir();
		$f = $dir . '/' . self::RUNNING;
		if (!is_file($f)) return null;
		$lock = @fopen($dir . '/.backup.lock', 'c');
		if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) { fclose($lock); return null; }   // still running
		try {
			$d = json_decode((string)@file_get_contents($f), true);
			@unlink($f);
			foreach (array_merge(glob($dir . '/.nunext-*.sql.gz.tmp') ?: [], glob($dir . '/.nunext-*.json.tmp') ?: []) as $t) @unlink($t);
			if (is_array($d) && isset($d['name']) && is_file($dir . '/' . basename((string)$d['name']))) @unlink($dir . '/' . basename((string)$d['name']));   // never a half zip
			return is_array($d) ? $d : ['since' => 0, 'reason' => '', 'sql' => ''];
		} finally {
			if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
		}
	}

	/** How many of the newest backups keep their SQL dump (0 = all). Setting in zzzzsys_nunext_setting. */
	public static function keepSql(): int
	{
		try {
			NuSchema::ensure();
			$v = nu_setting_value(self::KEEP_SQL_SETTING);
			return $v === null ? self::KEEP_SQL_DEFAULT : max(0, (int)$v);
		} catch (Throwable) {
			return self::KEEP_SQL_DEFAULT;
		}
	}

	public static function setKeepSql(int $n): void
	{
		NuSchema::ensure();
		$db = nu_db();
		$row = ['setting_value' => (string)max(0, min(999, $n)), 'updated_at' => date('Y-m-d H:i:s'), 'updated_by' => mb_substr((string)(NuAuth::user()['login'] ?? ''), 0, 50)];
		nu_setting_save(self::KEEP_SQL_SETTING, $row, $db);
		self::pruneSql();
	}

	/**
	 * Older backups lose their SQL dump: only the newest keepSql() backups with a complete dump keep it (the program files stay, so they
	 * can still be rolled back), and always the newest one of the whole database. A failed dump counts for nothing and goes as soon as a
	 * complete one was made after it. @return int number of dumps removed
	 */
	public static function pruneSql(): int
	{
		$keep = self::keepSql();
		if ($keep === 0) return 0;
		$n = 0;
		$with = array_values(array_filter(self::backups(), static fn($b) => !empty($b['sql']) && empty($b['sql']['removed'])));
		$good = array_values(array_filter($with, static fn($b) => !empty($b['sql']['complete'])));
		$stay = array_column(array_slice($good, 0, $keep), 'name');
		if (($full = self::newestFull($good)) !== null) $stay[] = $full;
		$at = array_search($good[0]['name'] ?? '', array_column($with, 'name'), true);      // newer than the newest complete one: failed ones to look at
		foreach ($with as $i => $b) {
			if (in_array($b['name'], $stay, true) || $at === false || $i < $at) continue;
			$f = self::backupPath($b['name']);
			$z = new ZipArchive();
			if (!$f || $z->open($f) !== true) continue;
			$meta = json_decode((string)$z->getFromName('backup.json'), true) ?: [];
			if ($z->locateName(self::SQL_ENTRY) !== false) $z->deleteName(self::SQL_ENTRY);
			if ($z->locateName(self::DB_FILE_ENTRY) !== false) $z->deleteName(self::DB_FILE_ENTRY);
			$meta['sql'] = (array)($meta['sql'] ?? []) + ['removed' => ''];
			$meta['sql']['removed'] = date('c');
			$z->addFromString('backup.json', json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
			if ($z->close()) $n++;
			@chmod($f, 0600);
		}
		return $n;
	}

	/** The newest backup with a complete dump of the whole database. @param list<array<string, mixed>> $all newest first */
	private static function newestFull(array $all): ?string
	{
		foreach ($all as $b) if (!empty($b['sql']['complete']) && empty($b['sql']['removed']) && ($b['sql']['scope'] ?? '') === 'all') return (string)$b['name'];
		return null;
	}

	private static function nunextTables(): array
	{
		$out = [];
		foreach (['zzzzsys_nunext_log', 'zzzzsys_nunext_form_history', 'zzzzsys_nunext_form_draft', 'zzzzsys_nunext_page', 'zzzzsys_nunext_user_2fa',
			'zzzzsys_nunext_token', 'zzzzsys_nunext_session', NuMigrate::TABLE] as $t) {
			if (nu_db()->tableExists($t)) $out[] = $t;
		}
		return $out;
	}

	/** [name, version, created, reason, size] newest first. */
	public static function backups(): array
	{
		$out = [];
		foreach (glob(self::backupDir() . '/nunext-*.zip') ?: [] as $f) {
			$meta = [];
			$z = new ZipArchive();
			if ($z->open($f) === true) { $meta = json_decode((string)$z->getFromName('backup.json'), true) ?: []; $z->close(); }
			if (($meta['product'] ?? '') !== 'nuNext') continue;
			$out[] = ['name' => basename($f), 'version' => (string)($meta['version'] ?? '?'), 'created' => (string)($meta['created'] ?? ''), 'reason' => (string)($meta['reason'] ?? ''),
				'by' => (string)($meta['by'] ?? ''), 'size' => (int)filesize($f), 'tables' => (array)($meta['tables'] ?? []),
				'sql' => is_array($meta['sql'] ?? null) ? $meta['sql'] : null];
		}
		usort($out, static fn($a, $b) => ((int)strtotime($b['created']) <=> (int)strtotime($a['created'])) ?: strcmp($b['name'], $a['name']));   // real time, not text (time zones)
		return $out;
	}

	public static function backupPath(string $name): ?string
	{
		if (!preg_match('/^nunext-[0-9a-z.\-]+\.zip$/', $name)) return null;
		$f = self::backupDir() . '/' . $name;
		return is_file($f) ? $f : null;
	}

	// ================================================================= deleting several backups, clean-up rule

	public const CLEANUP_SETTING = 'backup_cleanup';

	/**
	 * Backups that are never deleted by "Delete selected" or the clean-up rule: the newest backup (the way back from the last update)
	 * the newest one with the whole database, and the newest safety backup made before a roll back. Deleting one by one with its own button still works. @return array<string, string> name => reason key
	 */
	public static function protectedBackups(?array $all = null): array
	{
		$all ??= self::backups();
		$out = [];
		if ($all) $out[$all[0]['name']] = 'upd_bk_prot_newest';
		if (($full = self::newestFull($all)) !== null) $out[$full] ??= 'upd_bk_prot_full';
		foreach ($all as $b) {
			if (str_starts_with($b['reason'], 'before rollback')) { $out[$b['name']] ??= 'upd_bk_prot_safety'; break; }
		}
		return $out;
	}

	/**
	 * Deletes the named backups; protected ones and unknown names are skipped. One log entry for all.
	 * @param list<string> $names @return array{deleted: list<string>, bytes: int, skipped: list<string>}
	 */
	public static function deleteBackups(array $names, string $how = 'selected'): array
	{
		$all = self::backups();
		$prot = self::protectedBackups($all);
		$size = array_column($all, 'size', 'name');
		$out = ['deleted' => [], 'bytes' => 0, 'skipped' => []];
		foreach (array_unique(array_map('strval', $names)) as $n) {
			$f = self::backupPath($n);
			if (!$f || isset($prot[$n]) || !isset($size[$n])) { $out['skipped'][] = $n; continue; }
			if (!@unlink($f)) { $out['skipped'][] = $n; continue; }
			$out['deleted'][] = $n;
			$out['bytes'] += (int)$size[$n];
		}
		if ($out['deleted']) NuLog::write('nunext_backups_deleted', '', '', ['how' => $how, 'count' => count($out['deleted']), 'bytes' => $out['bytes'], 'files' => $out['deleted']]);
		return $out;
	}

	/** Clean-up rule: ['mode' => 'keep'|'age', 'n' => keep newest n / older than n days, 'auto' => after each update]. */
	public static function cleanupRule(): array
	{
		$v = [];
		try {
			$raw = nu_setting_value(self::CLEANUP_SETTING);
			$v = is_string($raw) ? (array)(json_decode($raw, true) ?: []) : [];
		} catch (Throwable $ig) { nu_ignored($ig); }
		$mode = ($v['mode'] ?? '') === 'age' ? 'age' : 'keep';
		return ['mode' => $mode, 'n' => max(1, min(9999, (int)($v['n'] ?? ($mode === 'age' ? 90 : 10)))), 'auto' => !empty($v['auto'])];
	}

	public static function setCleanupRule(string $mode, int $n, bool $auto): void
	{
		$row = ['setting_value' => json_encode(['mode' => $mode === 'age' ? 'age' : 'keep', 'n' => max(1, min(9999, $n)), 'auto' => $auto]),
			'updated_at' => date('Y-m-d H:i:s'), 'updated_by' => (string)(NuAuth::user()['login'] ?? '')];
		NuSchema::ensure();
		$db = nu_db();
		nu_setting_save(self::CLEANUP_SETTING, $row, $db);
	}

	/**
	 * Backups the rule would delete (newest first), protected ones left out: 'keep' = all but the newest n, 'age' = created more than
	 * n days ago. @return list<array> rows of backups()
	 */
	public static function cleanupPlan(string $mode, int $n, ?array $all = null, ?int $now = null): array
	{
		$all ??= self::backups();
		$prot = self::protectedBackups($all);
		$n = max(1, $n);
		$cut = ($now ?? time()) - $n * 86400;
		$out = [];
		foreach ($all as $i => $b) {
			if (isset($prot[$b['name']])) continue;
			$old = $mode === 'age' ? ($b['created'] !== '' && (int)strtotime($b['created']) < $cut) : $i >= $n;
			if ($old) $out[] = $b;
		}
		return $out;
	}

	/** After an update (install()): the clean-up rule when "automatically" is on. @return int deleted backups */
	public static function autoCleanup(): int
	{
		$r = self::cleanupRule();
		if (!$r['auto']) return 0;
		$plan = self::cleanupPlan($r['mode'], $r['n']);
		return $plan ? count(self::deleteBackups(array_column($plan, 'name'), 'auto')['deleted']) : 0;
	}

	/** Every program file the backup names is in it, complete. */
	private static function checkBackup(string $backupFile): void
	{
		$z = new ZipArchive();
		if ($z->open($backupFile) !== true) throw new RuntimeException(t('upd_err_zip'));
		try {
			$meta = json_decode((string)$z->getFromName('backup.json'), true);
			if (!is_array($meta) || ($meta['product'] ?? '') !== 'nuNext') throw new RuntimeException(t('upd_err_backup_invalid'));
			foreach ((array)$meta['files'] as $rel) {
				$st = $z->statName('files/' . $rel);
				if ($st === false || (is_file(NU_ROOT . '/' . $rel) && (int)$st['size'] !== (int)filesize(NU_ROOT . '/' . $rel))) throw new RuntimeException(t('upd_err_backup_file', (string)$rel));
			}
		} finally {
			$z->close();
		}
	}

	/** Code of the exception when files of two versions are mixed: the files before could not be put back either. */
	public const MIXED = 2;

	/**
	 * Program files of a backup back in place; files of the current version that the backup does not have are removed. All or nothing:
	 * every file is read and checked before the first one is replaced, and when one cannot be written the replaced ones are put back.
	 */
	public static function restoreFiles(string $backupFile, ?array $current = null): array
	{
		$z = new ZipArchive();
		if ($z->open($backupFile) !== true) throw new RuntimeException(t('upd_err_zip'));
		$meta = json_decode((string)$z->getFromName('backup.json'), true);
		if (!is_array($meta) || ($meta['product'] ?? '') !== 'nuNext') { $z->close(); throw new RuntimeException(t('upd_err_backup_invalid')); }
		$keep = array_flip(array_map('strval', (array)$meta['files']));
		$current ??= self::installedManifest();
		$stage = rtrim(sys_get_temp_dir(), '/\\') . '/nunext-restore-' . bin2hex(random_bytes(6));
		if (!@mkdir($stage . '/new', 0700, true) || !@mkdir($stage . '/old', 0700, true)) { $z->close(); throw new RuntimeException(t('upd_err_stage')); }
		$save = static function (string $file, string $data): void {
			if (!is_dir(dirname($file))) @mkdir(dirname($file), 0700, true);
			if (@file_put_contents($file, $data) !== strlen($data)) throw new RuntimeException(t('upd_err_stage'));
		};
		$same = static fn(string $a, string $b): bool => is_file($a) && is_file($b) && @hash_file('sha256', $a) === @hash_file('sha256', $b);
		try {
			$todo = [];
			foreach (array_keys($keep) as $rel) {
				$rel = (string)$rel;
				if (!self::safePath($rel) || self::isProtected($rel)) continue;
				$data = $z->getFromName('files/' . $rel);                          // false: missing, or its checksum is wrong
				if ($data === false) throw new RuntimeException(t('upd_err_backup_file', $rel));
				$save($stage . '/new/' . $rel, $data);
				// a file that is as in the backup is left alone: after a failed update the folder that could not be written has only such files
				if (!$same($stage . '/new/' . $rel, NU_ROOT . '/' . $rel)) $todo[] = $rel;
			}
			self::requireWritable(['files' => array_flip($todo)]);
			$done = [];
			try {
				foreach ($todo as $rel) {
					$now = NU_ROOT . '/' . $rel;
					if (is_file($now)) $save($stage . '/old/' . $rel, (string)file_get_contents($now));
					$done[] = $rel;
					self::put($stage . '/new/' . $rel, $rel);
				}
			} catch (Throwable $e) {
				try {
					foreach ($done as $rel) {
						if (is_file($stage . '/old/' . $rel)) { if (!$same($stage . '/old/' . $rel, NU_ROOT . '/' . $rel)) self::put($stage . '/old/' . $rel, $rel); }
						elseif (is_file(NU_ROOT . '/' . $rel)) @unlink(NU_ROOT . '/' . $rel);
					}
				} catch (Throwable $e2) {
					throw new RuntimeException(t('upd_rollback_mixed', $e->getMessage(), $e2->getMessage()), self::MIXED, $e);
				}
				throw new RuntimeException(t('upd_rollback_undone', $e->getMessage()), 0, $e);
			}
			$removed = [];
			foreach (array_keys((array)($current['files'] ?? [])) as $rel) {
				$rel = (string)$rel;
				if (isset($keep[$rel]) || self::isProtected($rel) || self::isLibrary($rel) || !self::safePath($rel)) continue;
				if (is_file(NU_ROOT . '/' . $rel) && @unlink(NU_ROOT . '/' . $rel)) $removed[] = $rel;
			}
			if (!isset($keep[self::MANIFEST])) @unlink(NU_ROOT . '/' . self::MANIFEST);   // the old version had none
			self::resetCaches();
			return ['version' => (string)$meta['version'], 'removed' => $removed];
		} finally {
			$z->close();
			self::rmTree($stage);
		}
	}

	private static function rmTree(string $dir): void
	{
		if ($dir === '' || !is_dir($dir)) return;
		$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
		foreach ($it as $f) $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
		@rmdir($dir);
	}

	/** The whole change history of the installed version (nunext-manifest.json), newest first. */
	public static function history(): array
	{
		$list = array_values(array_filter((array)(self::installedManifest()['changes'] ?? []), static fn($c) => is_array($c) && (string)($c['version'] ?? '') !== ''));
		usort($list, static fn($a, $b) => version_compare((string)$b['version'], (string)$a['version']));
		return $list;
	}

	/** Change text for the page: escaped, line breaks kept, **bold** shown bold. */
	public static function changeHtml(string $text): string
	{
		$text = str_replace(["\r\n", "\r"], "\n", trim($text));
		$text = (string)preg_replace('/[ \t]*\n(?![ \t]*(?:[-*•] |\n))[ \t]*/', ' ', $text); // reflow hard-wrapped lines, keep bullets and blank lines
		$html = '';
		foreach (explode("\n", $text) as $line) {
			if (preg_match('/^#{2,4}\s+(.+)$/', $line, $m)) $html .= '<div class="fw-semibold mt-2">' . h($m[1]) . '</div>'; // ### heading (older entries)
			else $html .= '<div>' . h($line) . '</div>';
		}
		// inline Markdown of the changelog: `code`, **bold**, *names of the interface*
		$html = (string)preg_replace('/`([^`<>]+)`/', '<code>$1</code>', $html);
		$html = (string)preg_replace('/(?<![*\w])\*(?![*\s])([^*<>\n]+?)(?<![\s*])\*(?![*\w])/u', '<em>$1</em>', (string)preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $html));
		return str_replace('<div></div>', '<div class="mt-2"></div>', $html);
	}

	/** The "what's new" entries of a manifest that are newer than $from. */
	public static function changesSince(array $changes, string $from): array
	{
		return array_values(array_filter($changes, static fn($c) => is_array($c) && version_compare((string)($c['version'] ?? '0'), $from, '>')));
	}
}

/*
 * Database steps of nuBuilder Next, each applied once and recorded in zzzzsys_nunext_migration (id, when, version).
 * They run after an update (Update page) and, for manual updates, with the first request of the globeadmin's
 * next session (NuSchema::ensure). Steps must be safe to repeat: they check what is there before changing it.
 */
final class NuMigrate
{
	public const TABLE = 'zzzzsys_nunext_migration';
	/** Were steps applied before this run (an existing installation)? Set by run(). */
	public static bool $earlier = false;
	public const ENTRY_NOTICE = 'entry_files_notice';

	/** api.php, cron.php, oauth.php and dbadmin.php got the nu prefix – the globeadmin sees a notice until hidden ($on false = hide). */
	public static function entryNotice(?bool $on = null): bool
	{
		try {
			NuSchema::ensure();
			$db = nu_db();
			$has = nu_setting_has(self::ENTRY_NOTICE);
			if ($on === null) return $has;
			if ($on && !$has) $db->insert('zzzzsys_nunext_setting',
				['zzzzsys_nunext_setting_id' => self::ENTRY_NOTICE, 'setting_value' => NU_VERSION, 'updated_at' => date('Y-m-d H:i:s'), 'updated_by' => 'update']);
			if (!$on && $has) $db->delete('zzzzsys_nunext_setting', 'zzzzsys_nunext_setting_id', self::ENTRY_NOTICE);
			return $on;
		} catch (Throwable) {
			return false;
		}
	}

	/** id => [description, function] – append new steps at the end, never change or reorder existing ones. */
	private static function steps(): array
	{
		return [
			'0001-own-tables' => ['nuBuilder Next tables: log, form history, 2FA, tokens, sessions, API, dashboards …', static fn() => NuSchema::create()],
			'0002-report-tables' => ['nuBuilder Forte report and SQL builder tables (zzzzsys_report, zzzzsys_access_report, zzzzsys_select, zzzzsys_select_clause) when missing', static fn() => NuReport::ensureTables()],
			'0003-translate-table' => ['nuBuilder Forte translation table (zzzzsys_translate) when missing – new installations have it, older ones got it only with the first saved translation', static fn() => NuTranslate::ensureTable()],
			'0004-cloner-tables' => ['nuBuilder Forte tables of saved Cloner and App cloner settings (zzzzsys_cloner, zzzzsys_app_cloner) when missing', static function (): void { NuClonerConfig::ensureTable(); NuAppClonerConfig::ensureTable(); }],
			'0005-setting-primary-db' => ['Settings table: row $nuConfigPrimaryDatabaseManagement (phpMyAdmin or Adminer) when missing', static function (): void { if (NuSettings::available()) NuSettings::addOwn(); }],
			// steps of nuBuilder Next itself start again after the upgrade baseline 0.8.321 (no paths from earlier versions)
			'0007-drop-vendor-layout' => ['Settings of nuBuilder Next: row vendor_layout of the former Admin tools view removed', static function (): void {
				if (nu_db()->tableExists('zzzzsys_nunext_setting')) nu_db()->run('DELETE FROM zzzzsys_nunext_setting WHERE zzzzsys_nunext_setting_id = ?', ['vendor_layout']);
			}],
			'0008-admin-roles' => ['nuBuilder Next admin roles (zzzzsys_nunext_admin_role, zzzzsys_nunext_admin_user) with the five default roles', static fn() => NuAdmin::ensure()],
			'0009-list-views' => ['nuBuilder Next list views (zzzzsys_nunext_list_view): layouts of the users and access level lists', static fn() => NuSchema::create()],
			'0010-home-layouts' => ['Start page: the layout becomes the shared layout "Standard" (saved layouts, zzzzsys_nunext_list_view)', static fn() => NuHome::migrateSingle()],
			'0011-audit' => ['Audit trail (zzzzsys_nunext_audit): table created, the record changes of the log copied into it', static fn() => NuAudit::copyFromLog()],
			'0012-notifications' => ['Notification centre (zzzzsys_nunext_notification, zzzzsys_nunext_notification_user); permission items NUNEXT_NOTIFY and NUNEXT_NOTIFY_OWN', static fn() => NuNotify::install()],
			'0013-setting-home-hooks' => ['Settings table: row $nuConfigHomeHooks (start page hooks on / off) when missing', static function (): void { if (NuSettings::available()) NuSettings::addOwn(); }],
			'0014-database-origin' => ['Settings of nuBuilder Next: row db_origin (new database, existing nuBuilder Forte database, or installed before 0.8.380)', static fn() => NuInstall::markOrigin(self::$earlier)],
			'0015-form-drafts' => ['Form drafts (zzzzsys_nunext_form_draft)', static fn() => NuSchema::create()],
			'0016-pages' => ['Page forms (zzzzsys_nunext_page)', static fn() => NuSchema::create()],
			'0017-presence' => ['Who has a record open (zzzzsys_nunext_presence)', static fn() => NuSchema::create()],
			'0018-home-hook-codes' => ['Start page hooks renamed: procedures nunext_home → nu_home, nunext_home_user → nu_home_user', static fn() => self::renameHomeHooks()],
			'0019-user-fields' => ['Custom user fields (zzzzsys_nunext_user_field); their values table is created with the first field', static fn() => NuSchema::create()],
			'0020-upload-template' => ['Uppy uploads: nuBuilder Forte\'s procedure nu_upload_file_template (hardened) and the snippet nu_upload_file_uppy_code_template when missing', static fn() => NuUpload::ensureTemplates()],
			'0021-recent' => ['Side bar: recently used pages and forms per user (zzzzsys_nunext_recent)', static fn() => NuSchema::create()],
			'0022-upload-template-folder' => ['Upload procedure nu_upload_file_template: files no longer in the web root (only an unchanged copy of the earlier template is replaced)', static fn() => NuUpload::replaceOldProcedure()],
			'0023-retire-tfm' => ['Tiny File Manager removed (File Manager = the page nuFiles): its library packs and the copy in third_party/tinyfilemanager/', static fn() => NuFileManager::retireTfm()],
			'0024-object-access' => ['Field data access: rules per object (zzzzsys_nunext_object_access)', static fn() => NuSchema::create()],
			'0025-user-access' => ['Additional access levels per user (zzzzsys_nunext_user_access)', static fn() => NuSchema::create()],
			'0026-user-home' => ['nuBuilder Forte\'s User Home (launch form nuuserhome with the tabs Main and Fast Forms) when missing', static fn() => NuUserHome::ensure()],
			'0027-themes' => ['Themes (zzzzsys_nunext_theme); an accent colour of Branding becomes the own theme "My theme", used by everyone', static fn() => NuTheme::migrateBranding()],
			'0028-welcome-templates' => ['Read-only welcome e-mail templates nu_send_welcome_email_template (group nunext, one per language) when missing', static fn() => NuWelcome::ensureTemplates()],
			'0029-webhooks' => ['Webhooks: definitions, outbox and attempts (zzzzsys_nunext_webhook, _webhook_call, _webhook_try)', static fn() => NuSchema::create()],
			'0030-data-export' => ['Data export: saved exports (zzzzsys_nunext_export)', static fn() => NuSchema::create()],
			'0031-log-indexes' => ['Indexes on the log (object + record, user + event + time, login, object) and the audit trail (login): record info, log filters, last login of the users list', static fn() => NuSchema::ensureIndexes()],
			'0032-permission-types' => ['Types of permission items (zzzzsys_nunext_permission_type): Data import into chosen tables', static fn() => NuSchema::create()],
			'0033-entry-files' => ['Entry files renamed (cron.php → nucron.php, dbadmin.php → nudbadmin.php): a notice for the globeadmin on the start page after an update', static fn() => self::$earlier ? NuMigrate::entryNotice(true) : null],
			'0034-passkeys' => ['Passkeys (zzzzsys_nunext_passkey): a second factor besides the authenticator app, signing in without a password', static fn() => NuSchema::create()],
			'0035-passkey-backed-up' => ['Passkeys: the column backup becomes backed_up (BACKUP is a reserved word of SQL Server)', static function (): void {
				NuSchema::create();                                // adds backed_up
				$db = nu_db();
				$t = 'zzzzsys_nunext_passkey';
				if (!$db->tableExists($t) || !isset(array_change_key_case($db->columns($t))['backup'])) return;
				$q = $db->quoteName('backup');
				$db->run("UPDATE $t SET backed_up = $q WHERE backed_up IS NULL");
				$db->run("ALTER TABLE $t DROP COLUMN $q");
				NuDB::forgetColumns($t);
			}],
			'0036-pwreset-templates' => ['Read-only e-mail templates nu_password_reset_template (group nunext, one per language) for the password reset of the user form', static fn() => NuPwReset::ensureTemplates()],
			'0037-setting-phone-back' => ['Settings table: row nuPhoneBackButton (Back button on phones: text, icon or hidden) when missing', static function (): void { if (NuSettings::available()) NuSettings::addOwn(); }],
			'0038-user-help' => ['User help pages (zzzzsys_nunext_help): help for the users of the application, opened from forms, tabs and fields', static fn() => NuSchema::create()],
			'0039-projects' => ['Projects (zzzzsys_nunext_project, _item, _note, _task): forms, procedures, reports … that belong together, with notes and to-dos', static fn() => NuSchema::create()],
			'0040-report-versions' => ['Report versions (zzzzsys_nunext_report_version): the layout of a report before an AI change or a restore', static fn() => NuSchema::create()],
			'0041-ai-providers' => ['AI providers and their usage (zzzzsys_nunext_ai_provider, zzzzsys_nunext_ai_call)', static fn() => NuSchema::create()],
			'0042-opened' => ['"Last opened" of forms, procedures, reports and SQL queries (zzzzsys_nunext_opened)', static fn() => NuSchema::create()],
			'0043-code-replace' => ['Search and replace of the code search: undo data (zzzzsys_nunext_code_replace)', static fn() => NuSchema::create()],
			'0044-start-page-forte' => ['Start page of access levels: on a database from nuBuilder Forte every level with a Home form starts on it, as in Forte', static fn() => NuHome::startFromForte()],
			'0045-recycle' => ['Recycle bin for records (zzzzsys_nunext_recycle): forms that keep their deleted records for a number of days', static fn() => NuSchema::create()],
			'0046-upload-template-name' => ['Upload template (procedure nu_upload_file_template): two files of the same name at the same moment get two names', static fn() => NuUpload::replaceOldProcedure()],
			'0046-user-created' => ['Users without a created date get it from the log (sus_json NUNEXT_CREATED) – for sorting the users list by Created', static function (): void { NuUserJson::fillCreated(); }],
			'0047-signup' => ['Registration on the sign-in page: requests and invitation links (zzzzsys_nunext_signup, _signup_invite); off until switched on', static fn() => NuSchema::create()],
			'0048-push' => ['Notifications on phones and computers while closed (zzzzsys_nunext_push); off until switched on', static fn() => NuSchema::create()],
		];
	}

	/**
	 * What each step changes, for the preview of an update (install/db_changes.json): id => list of [table, kind, what];
	 * kind: table (created when missing), column, type, data. Add an entry for every new step.
	 */
	public const CHANGES = [
		'0001-own-tables' => [['zzzzsys_nunext_*', 'table', 'nuBuilder Next tables created when missing (log, form history, 2FA, tokens, sessions, settings, API, dashboards …)']],
		'0002-report-tables' => [['zzzzsys_report', 'table', 'created when missing'], ['zzzzsys_access_report', 'table', 'created when missing'],
			['zzzzsys_select', 'table', 'created when missing'], ['zzzzsys_select_clause', 'table', 'created when missing']],
		'0003-translate-table' => [['zzzzsys_translate', 'table', 'created when missing']],
		'0004-cloner-tables' => [['zzzzsys_cloner', 'table', 'created when missing'], ['zzzzsys_app_cloner', 'table', 'created when missing']],
		'0005-setting-primary-db' => [['zzzzsys_config', 'data', 'row $nuConfigPrimaryDatabaseManagement added when missing']],
		'0007-drop-vendor-layout' => [['zzzzsys_nunext_setting', 'data', 'row vendor_layout deleted']],
		'0008-admin-roles' => [['zzzzsys_nunext_admin_role', 'table', 'created when missing'], ['zzzzsys_nunext_admin_user', 'table', 'created when missing'],
			['zzzzsys_nunext_admin_role', 'data', 'five default roles inserted when the table is empty']],
		'0009-list-views' => [['zzzzsys_nunext_list_view', 'table', 'created when missing']],
		'0010-home-layouts' => [['zzzzsys_nunext_list_view', 'data', 'the start page layout inserted as shared layout "Standard" (list_key home) and set as default'],
			['zzzzsys_nunext_setting', 'data', 'row home_layout moved there and deleted']],
		'0011-audit' => [['zzzzsys_nunext_audit', 'table', 'created when missing'],
			['zzzzsys_nunext_audit', 'data', 'record changes of zzzzsys_nunext_log (record_inserted, record_updated, record_deleted) copied, one row per column']],
		'0012-notifications' => [['zzzzsys_nunext_notification', 'table', 'created when missing'], ['zzzzsys_nunext_notification_user', 'table', 'created when missing'],
			['zzzzsys_permission_item', 'data', 'items NUNEXT_NOTIFY and NUNEXT_NOTIFY_OWN added when missing (group "nuBuilder Next")']],
		'0013-setting-home-hooks' => [['zzzzsys_config', 'data', 'row $nuConfigHomeHooks added when missing']],
		'0014-database-origin' => [['zzzzsys_nunext_setting', 'data', 'row db_origin added when missing']],
		'0015-form-drafts' => [['zzzzsys_nunext_form_draft', 'table', 'created when missing']],
		'0016-pages' => [['zzzzsys_nunext_page', 'table', 'created when missing']],
		'0017-presence' => [['zzzzsys_nunext_presence', 'table', 'created when missing']],
		'0018-home-hook-codes' => [['zzzzsys_php', 'data', 'sph_code nunext_home → nu_home and nunext_home_user → nu_home_user (only when the new code is not taken)'],
			['zzzzsys_config', 'data', 'description of the row $nuConfigHomeHooks names nu_home']],
		'0019-user-fields' => [['zzzzsys_nunext_user_field', 'table', 'created when missing (zzzzsys_nunext_user_ext follows when the first field is added)']],
		'0020-upload-template' => [['zzzzsys_php', 'data', 'procedure nu_upload_file_template added when no procedure has that code'],
			['zzzzsys_code_snippet', 'data', 'snippet nu_upload_file_uppy_code_template (Uppy HTML of file objects) added when missing']],
		'0021-recent' => [['zzzzsys_nunext_recent', 'table', 'created when missing']],
		'0022-upload-template-folder' => [['zzzzsys_php', 'data', 'nu_upload_file_template replaced when it is an unchanged earlier template']],
		'0023-retire-tfm' => [['zzzzsys_nunext_log', 'data', 'files only: Tiny File Manager packs (vendor/packs/tinyfilemanager-*, third_party/tinyfilemanager*) deleted, logged']],
		'0024-object-access' => [['zzzzsys_nunext_object_access', 'table', 'created when missing']],
		'0025-user-access' => [['zzzzsys_nunext_user_access', 'table', 'created when missing']],
		'0026-user-home' => [['zzzzsys_form', 'data', 'form nuuserhome (User Home) added when missing – also checked with every later update'], ['zzzzsys_tab', 'data', 'its tabs Main and Fast Forms']],
		'0027-themes' => [['zzzzsys_nunext_theme', 'table', 'created when missing'], ['zzzzsys_nunext_setting', 'data', 'Branding\'s accent colour (if set) moved into the own theme "My theme" (row theme)']],
		'0032-permission-types' => [['zzzzsys_nunext_permission_type', 'table', 'created when missing']],
		'0033-entry-files' => [['zzzzsys_nunext_setting', 'data', 'row entry_files_notice added after an update (notice: entry files renamed)']],
		'0035-passkey-backed-up' => [['zzzzsys_nunext_passkey', 'column', 'backed_up added; the values of backup copied, then backup dropped (installations of 0.8.877–0.8.884 on MySQL)']],
		'0034-passkeys' => [['zzzzsys_nunext_passkey', 'table', 'created when missing']],
		'0031-log-indexes' => [['zzzzsys_nunext_log', 'index', 'ix_zzzzsys_nunext_log_object_record (object, record_id), ix_zzzzsys_nunext_log_user_event (user_id, event, log_time), login, object when missing'], ['zzzzsys_nunext_audit', 'index', 'login when missing']],
		'0030-data-export' => [['zzzzsys_nunext_export', 'table', 'created when missing']],
		'0029-webhooks' => [['zzzzsys_nunext_webhook', 'table', 'created when missing'], ['zzzzsys_nunext_webhook_call', 'table', 'created when missing'], ['zzzzsys_nunext_webhook_try', 'table', 'created when missing']],
		'0028-welcome-templates' => [['zzzzsys_email_template', 'data', 'read-only templates nu_send_welcome_email_template, group nunext, one per language (ids nx_welcome_…) added when missing – also checked with every later update']],
		'0036-pwreset-templates' => [['zzzzsys_email_template', 'data', 'read-only templates nu_password_reset_template, group nunext, one per language (ids nx_pwreset_…) added when missing – also checked with every later update']],
		'0037-setting-phone-back' => [['zzzzsys_config', 'data', 'row nuPhoneBackButton added when missing']],
		'0038-user-help' => [['zzzzsys_nunext_help', 'table', 'created when missing']],
		'0039-projects' => [['zzzzsys_nunext_project', 'table', 'created when missing'], ['zzzzsys_nunext_project_item', 'table', 'created when missing'],
			['zzzzsys_nunext_project_note', 'table', 'created when missing'], ['zzzzsys_nunext_project_task', 'table', 'created when missing']],
		'0040-report-versions' => [['zzzzsys_nunext_report_version', 'table', 'created when missing']],
		'0041-ai-providers' => [['zzzzsys_nunext_ai_provider', 'table', 'created when missing'], ['zzzzsys_nunext_ai_call', 'table', 'created when missing']],
		'0042-opened' => [['zzzzsys_nunext_opened', 'table', 'created when missing']],
		'0043-code-replace' => [['zzzzsys_nunext_code_replace', 'table', 'created when missing']],
		'0044-start-page-forte' => [['zzzzsys_nunext_setting', 'data', 'row start_page: access levels with a Home form start on it (database from nuBuilder Forte only)']],
		'0045-recycle' => [['zzzzsys_nunext_recycle', 'table', 'created when missing']],
		'0046-upload-template-name' => [['zzzzsys_php', 'data', 'row nu_upload_file_template: the current text when it was not edited']],
		'0046-user-created' => [['zzzzsys_user', 'data', 'sus_json NUNEXT_CREATED of users without one, from the log\'s creation entry']],
		'0047-signup' => [['zzzzsys_nunext_signup', 'table', 'created when missing'], ['zzzzsys_nunext_signup_invite', 'table', 'created when missing']],
		'0048-push' => [['zzzzsys_nunext_push', 'table', 'created when missing'], ['zzzzsys_nunext_notification', 'column', 'sent_push_at added']],
	];

	/** the start page hook procedures got the codes nu_home / nu_home_user – existing ones are renamed once (not when the new code is taken). */
	public static function renameHomeHooks(): void
	{
		$db = nu_db();
		if (!$db->tableExists('zzzzsys_php')) return;
		foreach (['nunext_home' => NuHomeHook::CODE, 'nunext_home_user' => NuHomeHook::CODE_USER] as $old => $new) {
			if ((int)$db->value('SELECT COUNT(*) FROM zzzzsys_php WHERE sph_code = ?', [$new]) > 0) continue;
			$db->run('UPDATE zzzzsys_php SET sph_code = ? WHERE sph_code = ?', [$new, $old]);
		}
		if ($db->tableExists('zzzzsys_config')) {   // the description of the row $nuConfigHomeHooks named the old code
			$db->run("UPDATE zzzzsys_config SET cfg_description = ? WHERE zzzzsys_config_id = 'nunexthomehooks' AND cfg_description LIKE '%nunext_home%'",
				[array_column(NuSettings::OWN, 'cfg_description', 'zzzzsys_config_id')['nunexthomehooks']]);
		}
	}

	/** Steps with their descriptions and changes (for install/db_changes.json). @return list<array{id: string, description: string, changes: list<array>}> */
	public static function catalog(): array
	{
		$out = [];
		foreach (self::steps() as $id => [$desc]) {
			$out[] = ['id' => $id, 'description' => $desc, 'changes' => array_map(static fn($c) => ['table' => $c[0], 'kind' => $c[1], 'what' => $c[2]], self::CHANGES[$id] ?? [])];
		}
		return $out;
	}

	/** Ids of all database steps this version knows (integrity check: steps of a newer version in the database). @return list<string> */
	public static function stepIds(): array
	{
		return array_map('strval', array_keys(self::steps()));
	}

	/** Ids of the steps already applied in this database. @return string[] */
	public static function appliedIds(): array
	{
		self::ensureTable();
		return array_map('strval', array_column(nu_db()->all('SELECT ' . self::TABLE . '_id AS id FROM ' . self::TABLE), 'id'));
	}

	public static function ensureTable(): void
	{
		NuDDL::ensureTable(self::TABLE, [self::TABLE . '_id' => 'text:50', 'applied_at' => 'datetime', 'version' => 'text:20', 'description' => 'text:255']);
	}

	/** Steps of this version that are not applied yet. @return list<string> */
	public static function pending(): array
	{
		try {
			if (!nu_db()->tableExists(self::TABLE)) return [];                     // not set up yet: nothing to wait for
			$done = array_map('strval', array_column(nu_db()->all('SELECT ' . self::TABLE . '_id AS id FROM ' . self::TABLE), 'id'));
			return array_values(array_diff(array_map('strval', array_keys(self::steps())), $done));
		} catch (Throwable $ig) { nu_ignored($ig, 'database not reachable'); return []; }
	}

	/** @return array<int, array{id: string, description: string, applied: ?string, version: ?string}> */
	public static function status(): array
	{
		self::ensureTable();
		$done = [];
		foreach (nu_db()->all('SELECT * FROM ' . self::TABLE) as $r) $done[(string)$r[self::TABLE . '_id']] = $r;
		$out = [];
		foreach (self::steps() as $id => [$desc]) {
			$out[] = ['id' => $id, 'description' => $desc, 'applied' => isset($done[$id]) ? (string)$done[$id]['applied_at'] : null, 'version' => $done[$id]['version'] ?? null];
		}
		return $out;
	}

	/** Areas of the update page's step list, in the order they are shown. */
	public const AREAS = ['next', 'forte', 'settings', 'code', 'structure', 'files'];

	/**
	 * The steps for the update page: status() plus a short title (text upd_mig_<number>, else the description), the area
	 * (AREAS), the kinds of change and the tables – area, kinds and tables come from CHANGES.
	 * @return list<array{id: string, n: string, title: string, description: string, applied: ?string, version: mixed,
	 *   area: string, kinds: list<string>, tables: list<string>}>
	 */
	public static function overview(): array
	{
		$out = [];
		foreach (self::status() as $s) {
			$n = substr($s['id'], 0, 4);
			$key = 'upd_mig_' . $n;
			$title = t($key);
			$ch = self::CHANGES[$s['id']] ?? [];
			$kinds = $tables = [];
			$files = false;
			foreach ($ch as [$table, $kind, $what]) {
				if (str_starts_with((string)$what, 'files only')) { $files = true; continue; }
				$kinds[$kind] = true;
				$tables[$table] = true;
			}
			if ($files) $kinds['files'] = true;
			$out[] = $s + ['n' => $n, 'title' => $title === $key ? $s['description'] : $title,
				'area' => self::areaOf($kinds, array_keys($tables)), 'kinds' => array_keys($kinds), 'tables' => array_keys($tables)];
		}
		return $out;
	}

	/** @param array<string, bool> $kinds @param list<string> $tables */
	private static function areaOf(array $kinds, array $tables): string
	{
		if (isset($kinds['files']) && !$tables) return 'files';
		if (isset($kinds['index']) || isset($kinds['column'])) return 'structure';
		$code = ['zzzzsys_php', 'zzzzsys_email_template', 'zzzzsys_code_snippet'];
		if (array_intersect($tables, $code)) return 'code';
		$settings = ['zzzzsys_config', 'zzzzsys_nunext_setting', 'zzzzsys_nunext_list_view'];
		if (!isset($kinds['table']) && !array_diff($tables, $settings)) return 'settings';
		foreach ($tables as $tb) if (str_starts_with($tb, 'zzzzsys_nunext_')) return 'next';
		return 'forte';
	}

	private static bool $running = false;

	/** Runs the steps not applied yet. @return string[] ids applied now */
	public static function run(): array
	{
		// a step, or the log entry about it, may ask for the own tables (NuSchema::ensure), which comes here again: this request is at it already –
		// waiting for the lock would be waiting for itself
		if (self::$running) return [];
		self::$running = true;
		// one request at a time: the update page and a user's page would both start the same step
		$lock = @fopen(NuUpdate::backupDir() . '/.migrate.lock', 'c');
		if ($lock) for ($i = 0; $i < 600 && !flock($lock, LOCK_EX | LOCK_NB); $i++) usleep(100000);
		try {
			return self::apply();
		} finally {
			self::$running = false;
			if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
		}
	}

	/** @return list<string> */
	private static function apply(): array
	{
		self::ensureTable();
		$db = nu_db();
		$done = array_flip(array_map('strval', array_column($db->all('SELECT ' . self::TABLE . '_id AS id FROM ' . self::TABLE), 'id')));
		self::$earlier = $done !== [];                       // steps of an earlier request: nuBuilder Next was installed before (step 0014)
		$applied = [];
		foreach (self::steps() as $id => [$desc, $fn]) {
			if (isset($done[$id])) continue;
			try {
				$fn();
			} catch (Throwable $e) {
				NuUpdate::hold((string)$id, $e->getMessage());
				throw new RuntimeException($id . ': ' . $e->getMessage(), 0, $e);
			}
			$db->insert(self::TABLE, [self::TABLE . '_id' => $id, 'applied_at' => date('Y-m-d H:i:s'),
				'version' => NU_VERSION, 'description' => mb_substr($desc, 0, 255)]);
			$applied[] = $id;
		}
		NuUpdate::release();
		// checked with every run (installation, each update), not only once: a database without it gets nuBuilder Forte's User Home
		if (!in_array('0026-user-home', $applied, true)) {
			try { NuUserHome::ensure(); } catch (Throwable $e) { error_log('nuBuilder Next User Home: ' . $e->getMessage()); }
		}
		if (!in_array('0028-welcome-templates', $applied, true)) {   // the read-only welcome templates, also every run
			try { NuWelcome::ensureTemplates(); } catch (Throwable $e) { error_log('nuBuilder Next welcome templates: ' . $e->getMessage()); }
		}
		if (!in_array('0036-pwreset-templates', $applied, true)) {   // the read-only password reset templates, also every run
			try { NuPwReset::ensureTemplates(); } catch (Throwable $e) { error_log('nuBuilder Next password reset templates: ' . $e->getMessage()); }
		}
		if ($applied) NuLog::write('nunext_migration', self::TABLE, '', ['steps' => $applied]);
		return $applied;
	}
}
