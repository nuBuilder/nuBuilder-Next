<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/** Functions of the page pages/nuinstall.php (code review R7: a page defines no global function). */
final class NuInstallPage
{
	/** Integrity check of the database the installer connects to (existing nuBuilder Forte database). */
	public static function integrity(array $S): array
	{
		try {
			NuDB::$override = NuInstall::connect($S['db']);
			return NuIntegrity::run();
		} catch (Throwable $e) {
			return ['items' => [['id' => 'failed', 'level' => 'info', 'list' => [$e->getMessage()], 'count' => 1]], 'errors' => 0, 'warnings' => 0, 'infos' => 1, 'checks' => 0, 'ms' => 0];
		} finally {
			NuDB::$override = null;
		}
	}

	/**
	 * Whether the dump's views would be refused: the database user may not create views (tried on the database when it exists already;
	 * a database the installer creates is not tried – its views are then left out on import and named afterwards).
	 * @param array<string, mixed> $db @param list<string> $views
	 */
	public static function viewsBlocked(array $db, array $views): bool
	{
		if (!$views || ($db['type'] ?? '') !== 'mysql') return false;
		try { return !NuSqlImport::canCreateView(NuInstall::connect($db)); } catch (Throwable $e) { return false; }
	}

	/** After nuconfig.php exists: nuBuilder Next's tables and database steps, token removed. Returns the done data. */
	public static function finish(?array &$S): array
	{
		$out = ['imported' => (int)($S['imported'] ?? 0), 'upgraded' => $S['upgraded'] ?? null, 'steps' => [], 'error' => '',
			'skipped' => (array)($S['skipped'] ?? []), 'skipped_sql' => (array)($S['skipped_sql'] ?? []), 'changed' => (array)($S['changed'] ?? [])];
		$existing = ($S['detect']['kind'] ?? '') === 'nubuilder';      // on an existing nuBuilder Forte database (marker file)
		try {
			NuInstall::keepPending(['existing' => $existing, 'langs' => array_values((array)($S['opt']['langs'] ?? []))]);
			NuSchema::allow();
			NuSchema::create();
			NuInstall::applyPending();
			$out['steps'] = NuMigrate::run();
		} catch (Throwable $e) {
			$out['error'] = $e->getMessage();
		}
		$out['libs'] = $S['libs_result'] ??= NuInstallPage::libs($S);
		if ($out['error'] !== '') {                       // the page offers "Try again"; else the globeadmin's first sign-in goes on here
			$out['admin'] = $S['admin']['user'];
			$S['finish_again'] = true;
			NuInstall::cleanup(false);
			return $out;
		}
		NuInstall::cleanup();
		$out['admin'] = $S['admin']['user'];
		$S = null;
		unset($_SESSION[NuSess::INSTALL]);
		return $out;
	}

	/**
	 * Installs the library packs ticked on the step "Libraries" – a failed one does not stop the installation (the update page
	 * can install it later). Packs left in _install/ move to _update/, so the update page still offers them.
	 * @return list<array{0: string, 1: string, 2: bool, 3: string}> title, version, ok, error
	 */
	public static function libs(?array $S): array
	{
		$out = [];
		$want = (array)($S['libs'] ?? []);
		if ($want) {
			try {
				$ov = NuLibs::overview(true, $S['libs_gh'] ?? ['libs' => []], (string)($S['db']['type'] ?? 'mysql'));
			} catch (Throwable $e) {
				return [[t('upd_libs'), '', false, $e->getMessage()]];
			}
			foreach ($want as $sl) {
				$best = $ov[$sl]['best'] ?? null;
				try {
					if (!$best) throw new RuntimeException(t('lp_err_nothing'));
					$r = NuLibs::installCandidate($best, 'installer');
					$out[] = [NuLibs::SLOTS[$sl]['title'], $r['version'], true, ''];
				} catch (Throwable $e) {
					error_log('nuBuilder Next install, library ' . $sl . ': ' . $e->getMessage());
					$out[] = [NuLibs::SLOTS[$sl]['title'], (string)($best['version'] ?? ''), false, $e->getMessage()];
				}
			}
		}
		foreach (glob(NU_ROOT . '/_install/nunext-lib-*.zip') ?: [] as $f) @rename($f, NuUpdate::folderDir() . '/' . basename($f));
		return $out;
	}

	/** The POST actions of pages/nuinstall.php – $nuIn: the page's variables before them; returned: what the page shows afterwards. */
	public static function post(array $nuIn): array
	{
		if (nu_is_post()) nu_csrf_verify();
		return [];
	}
}
