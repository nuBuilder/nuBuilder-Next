<?php
defined('NU_PAGE') || exit;

/**
 * nuFiles – file system operations. All paths given here are already resolved by NufGuard (realpaths inside a share root),
 * except where a method takes a share + relative path itself. Nothing here trusts the browser.
 */
final class NufFs
{
	/** Text types the editor opens (others: if the content is valid UTF-8 without NUL bytes). */
	public const TEXT_EXT = ['txt', 'md', 'csv', 'tsv', 'log', 'json', 'xml', 'html', 'htm', 'css', 'scss', 'less', 'js', 'mjs', 'ts', 'php', 'phtml', 'inc',
		'sql', 'ini', 'conf', 'cfg', 'yml', 'yaml', 'env', 'htaccess', 'sh', 'py', 'rb', 'pl', 'java', 'c', 'h', 'cpp', 'cs', 'go', 'vue', 'svg', 'tpl', 'twig', 'bat', 'ps1', 'properties', 'gitignore'];
	/** Inline previews: sniffed MIME types that a browser shows without running code. */
	public const INLINE = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/bmp', 'image/avif', 'image/x-icon', 'image/vnd.microsoft.icon',
		'application/pdf', 'video/mp4', 'video/webm', 'video/ogg', 'audio/mpeg', 'audio/ogg', 'audio/wav', 'audio/x-wav', 'audio/webm', 'audio/mp4', 'audio/flac', 'text/plain'];

	// ============================================================ listing and search

	public static function entry(array $share, string $abs, string $name): array
	{
		$isLink = is_link($abs);
		$real = $isLink ? realpath($abs) : $abs;
		$outside = $isLink && ($real === false || !NufGuard::inside($share['root'], $real));
		$isDir = !$outside && is_dir($abs);
		$st = @lstat($abs) ?: [];
		$size = $outside ? 0 : ($isDir ? 0 : (int)@filesize($abs));
		return [
			'name' => $name, 'type' => $isDir ? 'dir' : 'file', 'link' => $isLink, 'outside' => $outside,
			'size' => $size, 'mtime' => (int)($st['mtime'] ?? 0), 'ext' => $isDir ? '' : NufGuard::lastExtension($name),
			'writable' => !$outside && is_writable($abs), 'perms' => isset($st['mode']) ? substr(sprintf('%o', $st['mode']), -4) : '',
		];
	}

	public static function listDir(array $share, string $rel, int $max): array
	{
		$dir = NufGuard::folder($share, $rel);
		$seg = NufGuard::segments($rel);
		$items = [];
		$truncated = false;
		$h = @opendir($dir);
		if (!$h) throw new NufError('err_read', 500);
		while (($n = readdir($h)) !== false) {
			if ($n === '.' || $n === '..') continue;
			$abs = $dir . '/' . $n;
			$real = is_link($abs) ? (realpath($abs) ?: null) : $abs;
			if (NufGuard::denied($share, array_merge($seg, [$n]), $real)) continue;
			if (count($items) >= $max) { $truncated = true; break; }
			$items[] = self::entry($share, $abs, $n);
		}
		closedir($h);
		usort($items, static fn($a, $b) => [$a['type'] !== 'dir', mb_strtolower($a['name'])] <=> [$b['type'] !== 'dir', mb_strtolower($b['name'])]);
		return ['path' => NufGuard::join($seg), 'items' => $items, 'truncated' => $truncated,
			'writable' => is_writable($dir), 'free' => @disk_free_space($dir) ?: null];
	}

	/** Name search below $rel: case-insensitive part of the name, or a pattern with * and ?. No symlinks followed. */
	public static function search(array $share, string $rel, string $q, int $max): array
	{
		$start = NufGuard::folder($share, $rel);
		$q = trim($q);
		if ($q === '' || mb_strlen($q) > 200) throw new NufError('err_search');
		$glob = strpbrk($q, '*?') !== false;
		$needle = mb_strtolower($q);
		$found = [];
		$stack = [[$start, NufGuard::segments($rel), 0]];
		$t0 = microtime(true);
		$scanned = 0;
		$partial = false;
		while ($stack) {
			[$dir, $seg, $depth] = array_pop($stack);
			$h = @opendir($dir);
			if (!$h) continue;
			while (($n = readdir($h)) !== false) {
				if ($n === '.' || $n === '..') continue;
				$abs = $dir . '/' . $n;
				$s = array_merge($seg, [$n]);
				if (NufGuard::denied($share, $s, $abs)) continue;
				if (++$scanned % 500 === 0 && microtime(true) - $t0 > 8) { $partial = true; break 2; }
				$hit = $glob ? fnmatch($needle, mb_strtolower($n)) : str_contains(mb_strtolower($n), $needle);
				if ($hit) {
					$e = self::entry($share, $abs, $n);
					$e['dir'] = NufGuard::join($seg);
					$found[] = $e;
					if (count($found) >= $max) { $partial = true; break 2; }
				}
				if (!is_link($abs) && is_dir($abs) && $depth < 25) $stack[] = [$abs, $s, $depth + 1];
			}
			closedir($h);
		}
		return ['items' => $found, 'partial' => $partial, 'scanned' => $scanned];
	}

	// ============================================================ create, rename, move, copy

	public static function mkdir(array $share, string $relDir, string $name): string
	{
		$abs = NufGuard::fresh($share, $relDir, $name, true);
		if (!@mkdir($abs, 0775)) throw new NufError('err_write', 500);
		return $abs;
	}

	public static function newFile(array $share, string $relDir, string $name): string
	{
		$abs = NufGuard::fresh($share, $relDir, $name, false);
		$h = @fopen($abs, 'x');             // x = fails when it exists (no race)
		if (!$h) throw new NufError('err_write', 500);
		fclose($h);
		return $abs;
	}

	/** Rename in place. */
	public static function rename(array $share, string $rel, string $newName): array
	{
		$src = NufGuard::existing($share, $rel, false);
		$isDir = is_dir($src) && !is_link($src);
		$seg = NufGuard::segments($rel);
		array_pop($seg);
		$dst = NufGuard::fresh($share, NufGuard::join($seg), $newName, $isDir);
		if (!@rename($src, $dst)) throw new NufError('err_write', 500);
		return [$src, $dst];
	}

	/**
	 * Moves or copies $rels (relative to $from) into the folder $toRel of share $to. Existing names get " (2)". One entry after the
	 * other: $done is told of each one at once (the log is right also when a later one fails), a failed one leaves nothing half copied.
	 * @param callable(string, string): void $done source rel, target rel
	 * @return array{done: int, failed: list<array{0: string, 1: NufError}>}
	 */
	public static function transfer(array $from, array $rels, array $to, string $toRel, bool $copy, array $limits, callable $done): array
	{
		$target = NufGuard::folder($to, $toRel);
		$budget = ['files' => 0, 'bytes' => 0, 'max_files' => $limits['zip_max_entries'] * 10, 'max_bytes' => $limits['copy_max_mb'] * 1048576];
		$cross = $from['id'] !== $to['id'];                                           // into another share: its content rules apply too
		return self::each($rels, static function (string $rel) use ($from, $to, $target, $copy, $cross, &$budget, $done): bool {
			$src = NufGuard::existing($from, $rel, false);
			$name = basename($src);
			$isDir = is_dir($src) && !is_link($src);
			NufGuard::checkName($name, $to, $isDir);
			if ($isDir && NufGuard::inside($src, $target)) throw new NufError('err_into_self');
			if (!$copy && dirname($src) === $target) return false;                     // already there
			$dstName = NufGuard::unique($target, $name);
			$dst = $target . '/' . $dstName;
			if (!$isDir && $cross) NufGuard::checkContent($src, $to);
			if ($copy) {
				if ($isDir) self::checkTree($src, $to, $budget, $cross);
				self::copyWhole($src, $dst, $budget);
			} else {
				$free = ['files' => 0, 'bytes' => 0, 'max_files' => PHP_INT_MAX, 'max_bytes' => PHP_INT_MAX];
				if ($isDir) self::checkTree($src, $to, $free, $cross);
				if (!@rename($src, $dst)) {                                             // other file system: copy, then delete
					self::copyWhole($src, $dst, $budget);
					self::removeTree($src);
				}
			}
			$done(NufGuard::rel($from, $src), NufGuard::rel($to, $dst));
			return true;
		});
	}

	/** Errors that would hit every further entry too: the rest is not tried. */
	private const STOP = ['err_write', 'err_too_big', 'err_too_many', 'err_disk_full', 'err_trash_gone'];

	/**
	 * Runs $fn for each entry; what fails does not stop the others. When nothing at all worked, the error is thrown as before.
	 * @param callable(string): bool $fn true = counted as done
	 * @return array{done: int, failed: list<array{0: string, 1: NufError}>}
	 */
	public static function each(array $rels, callable $fn): array
	{
		$n = 0; $failed = []; $stop = null;
		foreach ($rels as $rel) {
			if ($stop) { $failed[] = [(string)$rel, $stop]; continue; }
			try {
				if ($fn((string)$rel)) $n++;
			} catch (NufError $e) {
				$failed[] = [(string)$rel, $e];
				if (in_array($e->key, self::STOP, true)) $stop = $e;
			}
		}
		if ($failed && $n === 0 && count($failed) === count($rels)) throw $failed[0][1];
		return ['done' => $n, 'failed' => $failed];
	}

	/** A copy that is complete or not there at all ($dst is a new name). */
	private static function copyWhole(string $src, string $dst, array &$budget): void
	{
		try {
			self::copyAny($src, $dst, $budget);
		} catch (Throwable $e) {
			if (file_exists($dst)) { try { self::removeTree($dst); } catch (Throwable) { /* the first error counts */ } }
			throw $e;
		}
	}

	/** Waits for its turn: one request at a time per $name (files being saved, uploads). Ends with the returned handle. @return resource|null */
	public static function lock(string $name)
	{
		$f = (NufConfig::$dataDir !== '' ? NufConfig::$dataDir . '/tmp' : sys_get_temp_dir()) . '/nuf-' . sha1($name) . '.lock';
		$h = @fopen($f, 'c');
		if (!$h) return null;
		@touch($f);                                                                    // in use: not for the housekeeping
		flock($h, LOCK_EX);
		return $h;
	}

	/** Every name inside a folder that goes to another share must pass that share's rules (no .php smuggled in via a folder). */
	private static function checkTree(string $dir, array $share, array &$budget, bool $content = false): void
	{
		$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
		foreach ($it as $f) {
			/** @var SplFileInfo $f */
			if ($f->isLink()) throw new NufError('err_link_in_tree');
			NufGuard::checkName($f->getFilename(), $share, $f->isDir());
			if ($content && $f->isFile()) NufGuard::checkContent($f->getPathname(), $share);
			if (++$budget['files'] > $budget['max_files']) throw new NufError('err_too_many');
		}
	}

	private static function copyAny(string $src, string $dst, array &$budget): void
	{
		if (is_link($src)) throw new NufError('err_link_in_tree');
		if (is_dir($src)) {
			if (!@mkdir($dst, 0775)) throw new NufError('err_write', 500);
			foreach (scandir($src) ?: [] as $n) {
				if ($n === '.' || $n === '..') continue;
				self::copyAny($src . '/' . $n, $dst . '/' . $n, $budget);
			}
			return;
		}
		$budget['bytes'] += (int)filesize($src);
		if ($budget['bytes'] > $budget['max_bytes']) throw new NufError('err_too_big');
		if (!@copy($src, $dst)) throw new NufError('err_write', 500);
	}

	public static function removeTree(string $path): void
	{
		if (is_link($path) || !is_dir($path)) { if (!@unlink($path)) throw new NufError('err_write', 500); return; }
		foreach (scandir($path) ?: [] as $n) {
			if ($n === '.' || $n === '..') continue;
			self::removeTree($path . '/' . $n);
		}
		if (!@rmdir($path)) throw new NufError('err_write', 500);
	}

	// ============================================================ permissions (globeadmin)

	/** chmod works here (not on Windows, not disabled by the host). */
	public static function chmodAvailable(): bool
	{
		return PHP_OS_FAMILY !== 'Windows' && function_exists('chmod') && function_exists('fileperms');
	}

	/** Owner and group of a path (names when posix is there, else the numbers). */
	public static function owner(string $abs): array
	{
		$uid = @fileowner($abs); $gid = @filegroup($abs);
		if ($uid === false) return [];
		// every posix_* function on its own: hosts disable single ones (disable_functions) – e.g. posix_geteuid there, posix_getpwuid not
		$user = static fn(int $id): string => function_exists('posix_getpwuid') && is_array($r = @posix_getpwuid($id)) && !empty($r['name']) ? (string)$r['name'] : (string)$id;
		$u = $user((int)$uid);
		$g = function_exists('posix_getgrgid') && is_array($r = @posix_getgrgid((int)$gid)) && !empty($r['name']) ? (string)$r['name'] : (string)$gid;
		$me = function_exists('posix_geteuid') ? $user((int)posix_geteuid()) : '';
		return ['owner' => $u, 'group' => $g, 'server_user' => $me, 'mode' => substr(sprintf('%o', (int)@fileperms($abs)), -3)];
	}

	/**
	 * Sets the permissions. $mode: three octal digits (no setuid / setgid / sticky); the owner keeps read (folders also execute), so the web
	 * server does not lock itself out. Recursive: folders get $mode, files $mode without execute bits; links are skipped, not followed.
	 * @return array{done: int, failed: int, links: int}
	 */
	public static function chmod(array $share, string $rel, string $mode, bool $recursive, int $cap): array
	{
		if (!preg_match('/^[0-7]{3}$/', $mode)) throw new NufError('err_chmod_mode');
		$m = octdec($mode);
		if (($m & 0400) === 0) throw new NufError('err_chmod_mode');
		$seg = NufGuard::segments($rel);
		if (!$seg) throw new NufError('err_root');
		if (is_link($share['root'] . '/' . NufGuard::join($seg))) throw new NufError('err_chmod_link');
		$abs = NufGuard::existing($share, $rel, false);
		$isDir = is_dir($abs);
		if ($isDir && ($m & 0100) === 0) throw new NufError('err_chmod_mode');
		$fileMode = $m & ~0111;
		$out = ['done' => 0, 'failed' => 0, 'links' => 0];
		$set = static function (string $p, int $md) use (&$out): void { clearstatcache(true, $p); if (@chmod($p, $md)) $out['done']++; else $out['failed']++; };
		if ($recursive && $isDir) {
			$n = 0;
			$walk = static function (string $dir) use (&$walk, &$n, &$out, $set, $m, $fileMode, $cap): void {
				foreach (scandir($dir) ?: [] as $name) {
					if ($name === '.' || $name === '..') continue;
					$p = $dir . '/' . $name;
					if (NufConfig::$dataDir !== '' && NufGuard::inside(NufConfig::$dataDir, $p)) continue;   // nuFiles' own data folder: never
					if (++$n > $cap) throw new NufError('err_too_many');
					if (is_link($p)) { $out['links']++; continue; }
					if (is_dir($p)) { $set($p, $m); $walk($p); } else $set($p, $fileMode);
				}
			};
			$walk($abs);
		}
		$set($abs, $m);
		if ($out['failed'] && $out['done'] === 0) throw new NufError('err_chmod', 500);
		return $out;
	}

	public static function treeSize(string $path, int $cap = 100000): array
	{
		if (!is_dir($path) || is_link($path)) return ['files' => 1, 'bytes' => (int)@filesize($path)];
		$files = 0; $bytes = 0;
		$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));
		foreach ($it as $f) { $files++; $bytes += (int)$f->getSize(); if ($files > $cap) break; }
		return ['files' => $files, 'bytes' => $bytes];
	}

	// ============================================================ trash

	/**
	 * Deletes: into the trash (data folder) when the share has trash on, else for good.
	 * $final: the user was told that there is no way back. Without it nothing is deleted for good – not even when the recycle bin
	 * of the share cannot be used (any more).
	 * @return string the trash id ('' when deleted for good)
	 */
	public static function delete(array $share, string $rel, array $user, bool $final = false): string
	{
		$src = NufGuard::existing($share, $rel, false);
		if (!$share['trash'] || NufConfig::$dataDir === '') {
			if (!$final) throw new NufError('err_trash_gone', 409);
			self::removeTree($src);
			return '';
		}
		$size = self::treeSize($src);
		$id = self::trashBox(['share' => $share['id'], 'path' => NufGuard::rel($share, $src), 'name' => basename($src),
			'type' => is_dir($src) && !is_link($src) ? 'dir' : 'file', 'user' => $user['login'] ?: $user['id'],
			'files' => $size['files'], 'bytes' => $size['bytes']]);
		$dst = NufConfig::$dataDir . '/trash/' . $id . '/item';
		if (!@rename($src, $dst)) {
			$b = ['files' => 0, 'bytes' => 0, 'max_files' => PHP_INT_MAX, 'max_bytes' => PHP_INT_MAX];
			try {
				self::copyAny($src, $dst, $b);
			} catch (Throwable $e) {
				self::dropBox($id);                                                    // the original was not touched
				throw $e;
			}
			self::removeTree($src);
		}
		return $id;
	}

	/** A new box in the recycle bin with its description written first: what lies in it can always be found and restored. */
	private static function trashBox(array $meta): string
	{
		$id = date('Ymd-His') . '-' . bin2hex(random_bytes(6));
		$box = NufConfig::$dataDir . '/trash/' . $id;
		if (!@mkdir($box, 0770)) throw new NufError('err_trash_gone', 409);
		$json = (string)json_encode(['id' => $id, 'deleted_at' => time()] + $meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
		if (@file_put_contents($box . '/meta.json', $json) !== strlen($json)) { self::dropBox($id); throw new NufError('err_trash_gone', 409); }
		return $id;
	}

	private static function dropBox(string $id): void
	{
		try { self::removeTree(NufConfig::$dataDir . '/trash/' . $id); } catch (Throwable) { /* an empty box stays */ }
	}

	/** Trash entries of the given share ids (null = all). */
	public static function trashList(?array $shareIds): array
	{
		$out = [];
		if (NufConfig::$dataDir === '') return $out;
		foreach (glob(NufConfig::$dataDir . '/trash/*/meta.json') ?: [] as $m) {
			$meta = json_decode((string)@file_get_contents($m), true);
			if (!is_array($meta) || !(file_exists(dirname($m) . '/item') || is_link(dirname($m) . '/item'))) continue;
			if ($shareIds !== null && !in_array($meta['share'] ?? '', $shareIds, true)) continue;
			$out[] = $meta;
		}
		usort($out, static fn($a, $b) => ($b['deleted_at'] ?? 0) <=> ($a['deleted_at'] ?? 0));
		return $out;
	}

	public static function trashMeta(string $id): array
	{
		if (!preg_match('/^\d{8}-\d{6}-[0-9a-f]{12}$/', $id)) throw new NufError('err_not_found', 404);
		$meta = json_decode((string)@file_get_contents(NufConfig::$dataDir . '/trash/' . $id . '/meta.json'), true);
		if (!is_array($meta)) throw new NufError('err_not_found', 404);
		return $meta;
	}

	/** Back to the original folder (or the share root if that is gone); a taken name gets " (2)". */
	public static function restore(array $share, array $meta): string
	{
		$box = NufConfig::$dataDir . '/trash/' . $meta['id'];
		$seg = NufGuard::segments((string)$meta['path']);
		$name = array_pop($seg);
		try { $dir = NufGuard::folder($share, NufGuard::join($seg)); } catch (NufError) { $dir = $share['root']; }
		NufGuard::checkName((string)$name, $share, ($meta['type'] ?? '') === 'dir');
		$dst = $dir . '/' . NufGuard::unique($dir, (string)$name);
		if (!@rename($box . '/item', $dst)) {
			$b = ['files' => 0, 'bytes' => 0, 'max_files' => PHP_INT_MAX, 'max_bytes' => PHP_INT_MAX];
			self::copyAny($box . '/item', $dst, $b);
			self::removeTree($box . '/item');
		}
		self::removeTree($box);
		return $dst;
	}

	public static function purge(string $id): void
	{
		self::trashMeta($id);
		self::removeTree(NufConfig::$dataDir . '/trash/' . $id);
	}

	/** Housekeeping, at most once per hour: trash older than trash_days, versions beyond versions_keep, upload chunks older than 1 day. */
	public static function housekeeping(array $limits): void
	{
		$d = NufConfig::$dataDir;
		if ($d === '') return;
		$stamp = $d . '/.nufiles-housekeeping';
		if (is_file($stamp) && filemtime($stamp) > time() - 3600) return;
		@touch($stamp);
		if ($limits['trash_days'] > 0) {
			foreach (self::trashList(null) as $m) {
				if (($m['deleted_at'] ?? time()) < time() - $limits['trash_days'] * 86400) { try { self::purge((string)$m['id']); } catch (Throwable) {} }
			}
		}
		foreach (glob($d . '/tmp/*') ?: [] as $f) if (@filemtime($f) < time() - 86400) @unlink($f);
		foreach (glob($d . '/thumbs/*/*') ?: [] as $f) if (@filemtime($f) < time() - self::THUMB_KEEP_DAYS * 86400) @unlink($f);   // not shown for a month, or of a file that changed / is gone
	}

	// ============================================================ thumbnails (grid view)

	public const THUMB_PX = 256;            // longest side
	public const THUMB_MAX_BYTES = 40 * 1024 * 1024;
	public const THUMB_MAX_PIXELS = 50_000_000;
	public const THUMB_KEEP_DAYS = 30;
	private const THUMB_TYPES = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_GIF => 'imagecreatefromgif', IMAGETYPE_WEBP => 'imagecreatefromwebp'];

	public static function thumbsAvailable(): bool
	{
		return function_exists('imagecreatetruecolor') && function_exists('getimagesize') && function_exists('imagecopyresampled') && function_exists('imagepng');
	}

	/** Bytes PHP may still use (PHP_INT_MAX without a limit). */
	private static function memoryFree(): int
	{
		$l = trim((string)(function_exists('ini_get') ? ini_get('memory_limit') : ''));
		if ($l === '' || $l === '-1') return PHP_INT_MAX;
		$n = (int)$l;
		$n *= match (strtolower(substr($l, -1))) { 'g' => 1 << 30, 'm' => 1 << 20, 'k' => 1 << 10, default => 1 };
		return max(0, $n - memory_get_usage(true));
	}

	/**
	 * The thumbnail of an image as [bytes, mime], or null (no GD, not a picture GD reads, too large for the memory).
	 * Kept in <data>/thumbs/<share>/<sha1(path|mtime|size)> – a changed file gets a new one, the old one goes with housekeeping.
	 */
	public static function thumb(array $share, string $abs): ?array
	{
		if (!self::thumbsAvailable()) return null;
		$size = (int)@filesize($abs);
		if ($size <= 0 || $size > self::THUMB_MAX_BYTES) return null;
		$cache = '';
		if (NufConfig::$dataDir !== '') {
			$dir = NufConfig::$dataDir . '/thumbs/' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string)$share['id']);
			$cache = $dir . '/' . sha1(NufGuard::rel($share, $abs) . '|' . (int)@filemtime($abs) . '|' . $size);
			foreach (['jpg' => 'image/jpeg', 'png' => 'image/png'] as $e => $mime) {
				if (is_file("$cache.$e")) {
					if (@filemtime("$cache.$e") < time() - 86400) @touch("$cache.$e");   // still in use
					return [(string)file_get_contents("$cache.$e"), $mime];
				}
			}
		}
		$info = @getimagesize($abs);
		if (!$info || !isset(self::THUMB_TYPES[$info[2]]) || !function_exists(self::THUMB_TYPES[$info[2]])) return null;
		[$w, $h] = $info;
		if ($w < 1 || $h < 1 || $w * $h > self::THUMB_MAX_PIXELS || $w * $h * 5 + (8 << 20) > self::memoryFree()) return null;
		$src = @(self::THUMB_TYPES[$info[2]])($abs);
		if (!$src) return null;
		if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data') && function_exists('imagerotate')) {
			$o = (int)(@exif_read_data($abs)['Orientation'] ?? 1);
			$deg = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
			if ($deg) { $r = imagerotate($src, $deg, 0); if ($r) { $src = $r; $w = imagesx($src); $h = imagesy($src); } }
		}
		$k = min(1, self::THUMB_PX / max($w, $h));
		$tw = max(1, (int)round($w * $k)); $th = max(1, (int)round($h * $k));
		$dst = imagecreatetruecolor($tw, $th);
		$alpha = $info[2] !== IMAGETYPE_JPEG;
		if ($alpha) { imagealphablending($dst, false); imagesavealpha($dst, true); imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127)); }
		imagecopyresampled($dst, $src, 0, 0, 0, 0, $tw, $th, $w, $h);
		ob_start();
		if ($alpha || !function_exists('imagejpeg')) { imagepng($dst, null, 7); $ext = 'png'; $mime = 'image/png'; }
		else { imagejpeg($dst, null, 82); $ext = 'jpg'; $mime = 'image/jpeg'; }
		$bytes = (string)ob_get_clean();
		if ($bytes === '') return null;
		if ($cache !== '') {
			if (!is_dir(dirname($cache))) @mkdir(dirname($cache), 0775, true);
			if (@file_put_contents("$cache.$ext.part", $bytes) !== false) @rename("$cache.$ext.part", "$cache.$ext");
		}
		return [$bytes, $mime];
	}

	/** Answers with the thumbnail (or a small SVG as it is – as a picture, scripts off) and ends the request; 204 (empty) when there is none. */
	public static function sendThumb(array $share, string $abs): never
	{
		$out = null;
		if (strtolower(pathinfo($abs, PATHINFO_EXTENSION)) === 'svg') {
			if ((int)filesize($abs) <= 1024 * 1024
				&& in_array(self::mime($abs), ['image/svg+xml', 'image/svg', 'text/xml', 'application/xml', 'text/plain', 'text/html'], true)) $out = [(string)file_get_contents($abs),
				'image/svg+xml'];
		} else {
			try { $out = self::thumb($share, $abs); } catch (Throwable) { $out = null; }
		}
		while (ob_get_level() > 0) ob_end_clean();
		header_remove('Content-Security-Policy');
		header('Content-Security-Policy: default-src \'none\'; style-src \'unsafe-inline\'; sandbox');
		header('X-Content-Type-Options: nosniff');
		if ($out === null) { http_response_code(204); header('Cache-Control: private, max-age=300'); exit; }   // 204, not 404: no error line in the browser's console
		header('Cache-Control: private, max-age=604800');   // the address carries the file's time and size
		header('Content-Type: ' . $out[1]);
		header('Content-Length: ' . strlen($out[0]));
		echo $out[0];
		exit;
	}

	// ============================================================ text editor

	public static function isText(string $abs, int $maxBytes): array
	{
		$size = (int)filesize($abs);
		if ($size > $maxBytes) return [false, 'too_big'];
		$data = (string)file_get_contents($abs);
		if (str_contains($data, "\0")) return [false, 'binary'];
		if (!mb_check_encoding($data, 'UTF-8')) return [false, 'encoding'];
		return [true, $data];
	}

	/**
	 * Saves text atomically: the old version goes to versions/ first, the new content is written to a temporary file in the same
	 * folder and renamed over the old one (keeps the permissions). $expectSha = sha1 of the content the editor loaded ('' = new).
	 */
	public static function save(array $share, string $abs, string $content, string $expectSha, bool $force, int $keep): array
	{
		$lock = self::lock('save:' . $abs);                                            // two people at the same moment: the second one sees the first one's text
		try {
			return self::saveLocked($share, $abs, $content, $expectSha, $force, $keep);
		} finally {
			if ($lock) fclose($lock);
		}
	}

	private static function saveLocked(array $share, string $abs, string $content, string $expectSha, bool $force, int $keep): array
	{
		$kept = true;
		clearstatcache(true, $abs);
		$exists = is_file($abs);
		if ($exists) {
			$current = (string)file_get_contents($abs);
			if (!$force && $expectSha !== '' && sha1($current) !== $expectSha) throw new NufError('err_conflict', 409);
			if ($keep > 0) $kept = self::keepVersion($share, $abs, $current, $keep);
		}
		$dir = dirname($abs);
		$tmp = $dir . '/.nufiles-' . bin2hex(random_bytes(6)) . '.tmp';
		if (@file_put_contents($tmp, $content, LOCK_EX) !== strlen($content)) { @unlink($tmp); throw new NufError('err_write', 500); }
		if ($exists) @chmod($tmp, fileperms($abs) & 0777);
		if (!@rename($tmp, $abs)) { @unlink($tmp); throw new NufError('err_write', 500); }
		clearstatcache(true, $abs);
		return ['sha' => sha1($content), 'size' => strlen($content), 'mtime' => (int)filemtime($abs), 'version_kept' => $kept];
	}

	private static function keepVersion(array $share, string $abs, string $current, int $keep): bool
	{
		if (NufConfig::$dataDir === '') return false;
		$dir = NufConfig::$dataDir . '/versions/' . $share['id'] . '/' . sha1(NufGuard::rel($share, $abs));
		if (!is_dir($dir) && !@mkdir($dir, 0770, true)) return false;
		$us = sprintf('%06d', (int)(fmod(microtime(true), 1) * 1000000));      // two saves in one second keep their order
		$bak = $dir . '/' . date('Ymd-His') . '-' . $us . '-' . substr(sha1($current), 0, 8) . '.bak';
		if (@file_put_contents($bak, $current) !== strlen($current)) { @unlink($bak); return false; }   // no room: the older versions stay
		@file_put_contents($dir . '/path.txt', NufGuard::rel($share, $abs));
		$all = glob($dir . '/*.bak') ?: [];
		sort($all);
		while (count($all) > $keep) @unlink(array_shift($all));
		return true;
	}

	public static function versions(array $share, string $abs): array
	{
		$dir = NufConfig::$dataDir . '/versions/' . $share['id'] . '/' . sha1(NufGuard::rel($share, $abs));
		$out = [];
		foreach (array_reverse(glob($dir . '/*.bak') ?: []) as $f) $out[] = ['id' => basename($f, '.bak'), 'size' => (int)filesize($f), 'mtime' => (int)filemtime($f)];
		return $out;
	}

	public static function versionContent(array $share, string $abs, string $id): string
	{
		if (!preg_match('/^\d{8}-\d{6}-\d{6}-[0-9a-f]{8}$/', $id)) throw new NufError('err_not_found', 404);
		$f = NufConfig::$dataDir . '/versions/' . $share['id'] . '/' . sha1(NufGuard::rel($share, $abs)) . '/' . $id . '.bak';
		if (!is_file($f)) throw new NufError('err_not_found', 404);
		return (string)file_get_contents($f);
	}

	/** PHP syntax check without exec(): token_get_all with TOKEN_PARSE throws ParseError. JSON: json_decode. */
	public static function lint(string $name, string $content): ?array
	{
		$ext = NufGuard::lastExtension($name);
		if (in_array($ext, ['php', 'phtml', 'inc', 'php8', 'php7'], true)) {
			try { token_get_all($content, TOKEN_PARSE); } catch (ParseError $e) { return ['line' => $e->getLine(), 'message' => $e->getMessage()]; }
		}
		if ($ext === 'json' && trim($content) !== '') {
			json_decode($content);
			if (json_last_error() !== JSON_ERROR_NONE) return ['line' => 0, 'message' => json_last_error_msg()];
		}
		return null;
	}

	// ============================================================ uploads in chunks

	/** Starts an upload: checks name, size and rights, writes a ticket into tmp/. */
	public static function uploadInit(array $share, string $relDir, string $name, int $size, bool $overwrite, array $user): array
	{
		$dir = NufGuard::folder($share, $relDir);
		NufGuard::checkName($name, $share, false);
		if (NufGuard::denied($share, array_merge(NufGuard::segments($relDir), [$name]))) throw new NufError('err_name_reserved');
		if ($size < 0 || $size > $share['max_upload']) throw new NufError('err_too_big_upload', 413, [round($share['max_upload'] / 1048576)]);
		$free = @disk_free_space($dir);
		if ($free !== false && $size > $free - 50 * 1048576) throw new NufError('err_disk_full', 507);
		if (NufConfig::$dataDir === '') throw new NufError('err_data_dir', 500);
		$token = bin2hex(random_bytes(16));
		$ticket = ['share' => $share['id'], 'dir' => NufGuard::rel($share, $dir), 'name' => $name, 'size' => $size, 'overwrite' => $overwrite,
			'user' => $user['id'], 'created' => time()];
		file_put_contents(NufConfig::$dataDir . '/tmp/' . $token . '.json', json_encode($ticket));
		touch(NufConfig::$dataDir . '/tmp/' . $token . '.part');
		return ['token' => $token];
	}

	public static function ticket(string $token, array $user): array
	{
		if (!preg_match('/^[0-9a-f]{32}$/', $token)) throw new NufError('err_upload_ticket', 400);
		$t = json_decode((string)@file_get_contents(NufConfig::$dataDir . '/tmp/' . $token . '.json'), true);
		if (!is_array($t) || ($t['user'] ?? null) !== $user['id']) throw new NufError('err_upload_ticket', 400);
		return $t;
	}

	/**
	 * Appends one chunk (uploaded file field "chunk") at $offset. When the last byte is in, the file is checked and moved into place.
	 * @return array{done:bool, received:int, path?:string, name?:string, replaced?:bool}
	 */
	public static function uploadChunk(array $share, string $token, int $offset, array $file, array $ticket, int $chunkMax): array
	{
		$part = NufConfig::$dataDir . '/tmp/' . $token . '.part';
		clearstatcache(true, $part);
		if (!is_file($part)) throw new NufError('err_upload_ticket');
		if ($offset === (int)$ticket['size'] && $offset === (int)filesize($part)) return self::uploadFinish($share, $token, $ticket);   // all there, only the end is missing
		if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$file['tmp_name'])) throw new NufError('err_upload_php', 400, [(int)($file['error'] ?? -1)]);
		$len = (int)$file['size'];
		if ($len <= 0 || $len > $chunkMax) throw new NufError('err_upload_chunk');
		if ($offset !== (int)filesize($part)) throw new NufError('err_upload_offset', 409, [(int)filesize($part)]);
		if ($offset + $len > (int)$ticket['size']) throw new NufError('err_upload_chunk');
		$in = fopen((string)$file['tmp_name'], 'rb');
		$out = fopen($part, 'ab');
		if (!$in || !$out) throw new NufError('err_write', 500);
		$wrote = stream_copy_to_stream($in, $out);
		fclose($in); fclose($out);
		if ($wrote !== $len) { $fh = fopen($part, 'r+b'); if ($fh) { ftruncate($fh, $offset); fclose($fh); } throw new NufError('err_disk_full', 507); }
		clearstatcache(true, $part);
		$received = (int)filesize($part);
		if ($received < (int)$ticket['size']) return ['done' => false, 'received' => $received];
		return self::uploadFinish($share, $token, $ticket);
	}

	/** Empty files have no chunk: finish right after init. */
	public static function uploadFinish(array $share, string $token, array $ticket): array
	{
		$part = NufConfig::$dataDir . '/tmp/' . $token . '.part';
		$again = false; $lock = null;
		try {
			NufGuard::checkContent($part, $share);
			$dir = NufGuard::folder($share, (string)$ticket['dir']);                      // again: the folder may be gone / moved
			NufGuard::checkName((string)$ticket['name'], $share, false);
			$name = (string)$ticket['name'];
			$lock = self::lock('name:' . $dir);                                           // two uploads of one name: the second one gets the next free name
			clearstatcache();
			$replaced = false;
			$dst = $dir . '/' . $name;
			if (file_exists($dst) || is_link($dst)) {
				if ($ticket['overwrite'] && is_file($dst) && !is_link($dst)) {
					$replaced = true;
				} else {
					$name = NufGuard::unique($dir, $name);
					$dst = $dir . '/' . $name;
				}
			}
			// the replaced file goes into the recycle bin first; when that does not work, it is not replaced
			$box = $replaced && $share['trash'] ? self::trashCopy($share, $dst) : '';
			if (!@rename($part, $dst)) {
				// another file system: copied next to the target under a name of its own, then renamed – never half a file under the real name
				$tmp = $dir . '/.nufiles-' . bin2hex(random_bytes(6)) . '.tmp';
				if (!@copy($part, $tmp) || filesize($tmp) !== filesize($part) || !@rename($tmp, $dst)) {
					@unlink($tmp);
					if ($box !== '') self::dropBox($box);
					throw new NufError('err_write', 500);
				}
			}
			@chmod($dst, 0664);
			return ['done' => true, 'received' => (int)$ticket['size'], 'path' => NufGuard::rel($share, $dst), 'name' => $name, 'replaced' => $replaced];
		} catch (NufError $e) {
			$again = $e->key === 'err_write';                                             // the data is complete: the browser may ask once more
			throw $e;
		} finally {
			if ($lock) fclose($lock);
			if (!$again) {
				@unlink(NufConfig::$dataDir . '/tmp/' . $token . '.json');
				if (is_file($part)) @unlink($part);
			}
		}
	}

	/** A copy of a file that an upload is going to replace, in the recycle bin under the path it has. */
	private static function trashCopy(array $share, string $file): string
	{
		$id = self::trashBox(['share' => $share['id'], 'path' => NufGuard::rel($share, $file), 'name' => basename($file),
			'type' => 'file', 'user' => 'upload (replaced)', 'files' => 1, 'bytes' => (int)filesize($file)]);
		$item = NufConfig::$dataDir . '/trash/' . $id . '/item';
		if (!@copy($file, $item) || filesize($item) !== filesize($file)) { self::dropBox($id); throw new NufError('err_trash_gone', 409); }
		return $id;
	}

	/** The result of a finished upload, kept for a day: an answer that got lost is given again instead of "expired". */
	public static function receipt(string $token, array $user, ?array $res = null): ?array
	{
		if (!preg_match('/^[0-9a-f]{32}$/', $token)) throw new NufError('err_upload_ticket', 400);
		$f = NufConfig::$dataDir . '/tmp/' . $token . '.done';
		if ($res !== null) { @file_put_contents($f, json_encode(['user' => $user['id'], 'res' => $res])); return $res; }
		$r = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
		return is_array($r) && ($r['user'] ?? null) === $user['id'] && is_array($r['res'] ?? null) ? $r['res'] : null;
	}

	// ============================================================ zip

	/** Zips $rels (relative to the share) into a new archive $name in the folder $relDir. */
	public static function zip(array $share, string $relDir, array $rels, string $name, array $limits): string
	{
		if (!class_exists('ZipArchive')) throw new NufError('err_no_zip', 500);
		if (!str_ends_with(strtolower($name), '.zip')) $name .= '.zip';
		$dir = NufGuard::folder($share, $relDir);
		NufGuard::checkName($name, $share, false);
		$dst = $dir . '/' . NufGuard::unique($dir, $name);
		self::zipTo($share, $rels, $dst, $limits);
		return $dst;
	}

	private static function numbered(string $path, int $i): string
	{
		$dir = str_contains($path, '/') ? substr($path, 0, (int)strrpos($path, '/') + 1) : '';
		$name = substr($path, strlen($dir));
		$dot = strpos($name, '.', 1);
		return $dir . ($dot === false ? $name . ' (' . $i . ')' : substr($name, 0, $dot) . ' (' . $i . ')' . substr($name, $dot));
	}

	/** Builds a zip file at $dst from share entries (skips symlinks and denied entries). */
	public static function zipTo(array $share, array $rels, string $dst, array $limits): void
	{
		$zip = new ZipArchive();
		if ($zip->open($dst, ZipArchive::CREATE | ZipArchive::EXCL) !== true) throw new NufError('err_write', 500);
		$files = 0; $bytes = 0; $used = [];
		$add = function (string $abs, string $inZip, array $seg) use (&$add, &$used, $zip, $share, &$files, &$bytes, $limits): void {
			if (is_link($abs) || NufGuard::denied($share, $seg, $abs)) return;
			if (++$files > $limits['zip_max_entries']) throw new NufError('err_too_many');
			if (is_dir($abs)) {
				$zip->addEmptyDir($inZip);
				foreach (scandir($abs) ?: [] as $n) {
					if ($n === '.' || $n === '..') continue;
					$add($abs . '/' . $n, $inZip . '/' . $n, array_merge($seg, [$n]));
				}
				return;
			}
			if (($used[mb_strtolower($inZip)] ?? '') === $abs) return;                     // chosen twice: itself and its folder
			for ($i = 2, $n = $inZip; isset($used[mb_strtolower($inZip)]); $i++) $inZip = self::numbered($n, $i);
			$used[mb_strtolower($inZip)] = $abs;
			$bytes += (int)filesize($abs);
			if ($bytes > $limits['zip_max_mb'] * 1048576) throw new NufError('err_too_big');
			if (!is_readable($abs) || !$zip->addFile($abs, $inZip)) throw new NufError('err_zip_read', 500, [basename($abs)]);
		};
		try {
			// entries of several folders (search results) with the same name: with their folders, so that each one is in the archive
			$same = array_count_values(array_map(static fn($r) => mb_strtolower(basename((string)$r)), array_unique($rels)));
			foreach (array_unique($rels) as $rel) {
				$abs = NufGuard::existing($share, (string)$rel, false);
				$seg = NufGuard::segments((string)$rel);
				$add($abs, ($same[mb_strtolower(basename((string)$rel))] ?? 1) > 1 ? NufGuard::join($seg) : basename($abs), $seg);
			}
		} catch (Throwable $e) {
			$zip->close();
			@unlink($dst);
			throw $e;
		}
		if (!$zip->close()) { @unlink($dst); throw new NufError('err_write', 500); }
	}

	/**
	 * Extracts an archive into a NEW folder next to it ("name" or "name (2)"). Zip-slip safe: every entry name goes through the
	 * guard (no absolute paths, no '..', no backslashes); symlink entries are skipped; total size and entry count are capped
	 * BEFORE anything is written; names a "files" share refuses are skipped and reported.
	 */
	public static function unzip(array $share, string $rel, array $limits): array
	{
		if (!class_exists('ZipArchive')) throw new NufError('err_no_zip', 500);
		$src = NufGuard::existing($share, $rel, false);
		if (!is_file($src)) throw new NufError('err_not_file');
		$zip = new ZipArchive();
		if ($zip->open($src, ZipArchive::RDONLY) !== true) throw new NufError('err_zip_open');
		$n = $zip->numFiles;
		if ($n > $limits['zip_max_entries']) { $zip->close(); throw new NufError('err_too_many'); }
		$total = 0;
		$plan = [];
		$skipped = [];
		for ($i = 0; $i < $n; $i++) {
			$st = $zip->statIndex($i);
			if (!$st) continue;
			$name = (string)$st['name'];
			$opsys = 0; $attr = 0;
			$zip->getExternalAttributesIndex($i, $opsys, $attr);
			$isLink = $opsys === ZipArchive::OPSYS_UNIX && ((($attr >> 16) & 0170000) === 0120000);
			$isDir = str_ends_with($name, '/');
			try {
				if ($isLink) throw new NufError('err_link_in_tree');
				if (str_starts_with($name, '/') || preg_match('~^[A-Za-z]:~', $name)) throw new NufError('err_path');
				$seg = NufGuard::segments(rtrim($name, '/'));
				if (!$seg) continue;
				foreach ($seg as $k => $s) NufGuard::checkName($s, $share, $isDir || $k < count($seg) - 1);
				if (NufGuard::denied($share, $seg)) throw new NufError('err_name_reserved');
			} catch (NufError $e) {
				$skipped[] = ['name' => mb_substr($name, 0, 200), 'reason' => $e->key];
				continue;
			}
			$total += (int)$st['size'];
			if ($total > $limits['zip_max_mb'] * 1048576) { $zip->close(); throw new NufError('err_too_big'); }
			$plan[] = [$i, $seg, $isDir, (int)$st['size']];
		}
		$dir = dirname($src);
		$base = preg_replace('/\.zip$/i', '', basename($src)) ?: 'archive';
		try { NufGuard::checkName($base, $share, true); } catch (NufError) { $base = 'archive'; }
		$target = $dir . '/' . NufGuard::unique($dir, $base);
		if (!@mkdir($target, 0775)) { $zip->close(); throw new NufError('err_write', 500); }
		$written = 0;
		foreach ($plan as [$i, $seg, $isDir, $declared]) {
			$path = $target . '/' . NufGuard::join($seg);
			if ($isDir) { if (!is_dir($path)) @mkdir($path, 0775, true); continue; }
			$parent = dirname($path);
			if (!is_dir($parent)) @mkdir($parent, 0775, true);
			$realParent = realpath($parent);
			if ($realParent === false || !NufGuard::inside($target, $realParent)) { $skipped[] = ['name' => NufGuard::join($seg), 'reason' => 'err_path']; continue; }
			if (file_exists($path)) { $skipped[] = ['name' => NufGuard::join($seg), 'reason' => 'err_exists']; continue; }
			$in = $zip->getStream($zip->getNameIndex($i));
			$out = @fopen($path, 'xb');
			if (!$in || !$out) { $skipped[] = ['name' => NufGuard::join($seg), 'reason' => 'err_write']; continue; }
			$copied = stream_copy_to_stream($in, $out, $declared + 1);      // never more than the archive declared (zip bomb with a lying size)
			fclose($in); fclose($out);
			if ($copied !== $declared) { @unlink($path); $skipped[] = ['name' => NufGuard::join($seg), 'reason' => 'err_zip_size']; continue; }
			try { NufGuard::checkContent($path, $share); } catch (NufError $e) { @unlink($path); $skipped[] = ['name' => NufGuard::join($seg), 'reason' => $e->key]; continue; }
			$written++;
		}
		$zip->close();
		return ['folder' => NufGuard::rel($share, $target), 'files' => $written, 'skipped' => $skipped];
	}

	// ============================================================ sending files

	public static function mime(string $abs): string
	{
		if (!function_exists('finfo_open')) return 'application/octet-stream';
		$m = (string)finfo_file(finfo_open(FILEINFO_MIME_TYPE), $abs);
		return $m !== '' ? $m : 'application/octet-stream';
	}

	/**
	 * Streams a file and ends the request. $inline only for INLINE types (sniffed, not by name); everything else is an attachment.
	 * Supports one byte range (video / audio seeking).
	 */
	public static function send(string $abs, string $name, bool $inline): never
	{
		$size = (int)filesize($abs);
		$mime = self::mime($abs);
		if ($inline && $mime === 'text/plain') $mime = 'text/plain; charset=utf-8';
		$inline = $inline && in_array(explode(';', $mime)[0], self::INLINE, true);
		while (ob_get_level() > 0) ob_end_clean();
		@set_time_limit(0);
		header_remove('Content-Security-Policy');
		header('Content-Security-Policy: default-src \'none\'; img-src \'self\' data:; media-src \'self\'; style-src \'unsafe-inline\'; frame-ancestors \'self\''
			. ($mime === 'application/pdf' ? '' : '; sandbox'));
		header('X-Content-Type-Options: nosniff');
		header('Cache-Control: private, no-store');
		header('Content-Type: ' . ($inline ? $mime : 'application/octet-stream'));
		$ascii = preg_replace('/[^\x20-\x7e]|["\\\\]/', '_', $name) ?: 'download';
		header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
		header('Accept-Ranges: bytes');
		$start = 0; $end = $size - 1;
		if (preg_match('/^bytes=(\d*)-(\d*)$/', (string)($_SERVER['HTTP_RANGE'] ?? ''), $m) && $size > 0) {
			if ($m[1] === '' && $m[2] !== '') { $start = max(0, $size - (int)$m[2]); }
			else { $start = (int)$m[1]; if ($m[2] !== '') $end = min($end, (int)$m[2]); }
			if ($start > $end || $start >= $size) { http_response_code(416); header('Content-Range: bytes */' . $size); exit; }
			http_response_code(206);
			header("Content-Range: bytes $start-$end/$size");
		}
		header('Content-Length: ' . ($size === 0 ? 0 : $end - $start + 1));
		if ($_SERVER['REQUEST_METHOD'] === 'HEAD' || $size === 0) exit;
		$h = fopen($abs, 'rb');
		if ($start) fseek($h, $start);
		$left = $end - $start + 1;
		while ($left > 0 && !feof($h) && !connection_aborted()) {
			$buf = fread($h, (int)min(1048576, $left));
			if ($buf === false) break;
			echo $buf;
			flush();
			$left -= strlen($buf);
		}
		fclose($h);
		exit;
	}
}
