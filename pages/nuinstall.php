<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * First-run installer – loaded by index.php for every request while nuconfig.php is missing (see core/nuinstall.php).
 */

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; font-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
session_name('nunext_install');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'httponly' => true, 'samesite' => 'Strict']);
session_start();

$p = (string)($_GET['p'] ?? '');
if ($p === 'fa') { http_response_code(404); exit; }
if ($p === 'lang') {                                   // language menu
	nu_set_lang(is_string($_GET['l'] ?? null) ? $_GET['l'] : 'de');
	parse_str((string)($_GET['r'] ?? ''), $back);
	nu_redirect(nu_url('install', ['step' => is_string($back['step'] ?? null) ? $back['step'] : null]));
}
NuInstallPage::post(get_defined_vars());   // the POST actions (code review R7, nuinstallpage.php)

// nuconfig.php exists already: only an installer session that waits for a hand-copied nuconfig.php may finish here
$late = !NuInstall::needed();
if ($late && !(is_array($_SESSION[NuSess::INSTALL] ?? null) && !empty($_SESSION[NuSess::INSTALL]['auth']) && (!empty($_SESSION[NuSess::INSTALL]['pending_config']) || !empty($_SESSION[NuSess::INSTALL]['finish_again'])))) {
	nu_redirect(nu_url('login'));
}

const NU_INS_STEPS = ['start', 'db', 'content', 'admin', 'options', 'libs', 'summary'];   // libs: library packs

// ------------------------------------------------------------------ state
$S = &$_SESSION[NuSess::INSTALL];
if (!is_array($S)) {
	$nubPath = NuInstall::nuBuilderPath();
	$nc = NuInstall::nuBuilderConfig($nubPath);
	$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
	$dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
	$S = [
		'auth' => false, 'reached' => 0, 'from_nub' => (bool)$nc,
		'db' => [
			'type' => in_array($nc['nuConfigDBType'] ?? 'mysql', ['sqlsrv', 'sqlite'], true) ? (string)$nc['nuConfigDBType'] : 'mysql',
			'host' => (string)($nc['nuConfigDBHost'] ?? '127.0.0.1'), 'port' => (string)($nc['nuConfigDBPort'] ?? '3306'),
			'name' => (string)($nc['nuConfigDBName'] ?? ''), 'user' => (string)($nc['nuConfigDBUser'] ?? ''), 'password' => (string)($nc['nuConfigDBPassword'] ?? ''),
			'trust' => true, 'create' => false,
		],
		'content' => ['choice' => $nubPath && is_file($nubPath . '/nubuilder4.sql') ? 'nubuilder' : 'nunext', 'confirm_other' => false],
		'admin' => ['user' => (string)($nc['nuConfigDBGlobeadminUsername'] ?? 'globeadmin'), 'password' => (string)($nc['nuConfigDBGlobeadminPassword'] ?? ''), 'email' => '', 'twofa' => false],
		'opt' => [
			'base_url' => ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir,
			'timezone' => in_array(date_default_timezone_get(), ['UTC', ''], true) ? 'Europe/Zurich' : date_default_timezone_get(),
			'timeout' => 120, 'nub_path' => (string)($nubPath ?? ''), 'shared' => false,
			'langs' => array_values(array_unique([nu_lang(), 'en'])),     // languages to include (welcome e-mail templates)
		],
		'detect' => null, 'pending_config' => null,
	];
}
// languages to include follow the language chosen for the installation until the Options step was saved
if (empty($S['opt_langs_set'])) $S['opt']['langs'] = array_values(array_unique([nu_lang(), 'en']));
$step = (string)($_GET['step'] ?? NU_INS_STEPS[min($S['reached'], count(NU_INS_STEPS) - 1)]);
if (!in_array($step, NU_INS_STEPS, true)) $step = 'start';
if (array_search($step, NU_INS_STEPS, true) > $S['reached'] || (!$S['auth'] && $step !== 'start')) $step = $S['auth'] ? NU_INS_STEPS[$S['reached']] : 'start';

$errors = [];
$notice = '';
$go = static function (string $to) use (&$S) {
	$S['reached'] = max($S['reached'], (int)array_search($to, NU_INS_STEPS, true));
	nu_redirect(nu_url('install', ['step' => $to]));
};
$needsToken = !NuInstall::isLocal();
$token = $needsToken ? NuInstall::token() : null;

// ------------------------------------------------------------------ actions
if ($late) {
	$step = 'summary';
	if (NuInstall::validConfig(NuInstall::configPath())) $done = NuInstallPage::finish($S);
	else $errors['_'] = t('ins_err_still_missing', NuInstall::configPath());
} elseif (nu_is_post()) {
	$action = nu_post('action');
	if ($action === 'back') {
		$i = max(0, (int)array_search($step, NU_INS_STEPS, true) - 1);
		nu_redirect(nu_url('install', ['step' => NU_INS_STEPS[$i]]));
	}
	switch ($step) {
		case 'start':
			if (!NuInstall::requirementsOk()) { $errors['_'] = t('ins_err_requirements'); break; }
			if ($needsToken && !$S['auth']) {
				if (NuInstall::locked()) { $errors['token'] = t('ins_err_locked'); break; }
				// install.allow (empty file created by FTP / SFTP) is always accepted; otherwise the token
				$entered = trim(nu_post('token'));
				$ok = NuInstall::allowFileExists() || ($token !== null && $entered !== '' && NuInstall::checkToken($entered));
				if (!$ok) { $errors['token'] = t($token === null ? 'ins_err_allow' : ($entered === '' ? 'ins_err_token_empty' : 'ins_err_token')); break; }
			}
			$S['auth'] = true;
			session_regenerate_id(true);
			$go('db');

		case 'db':
			$ty = in_array(nu_post('type'), ['sqlsrv', 'sqlite'], true) ? nu_post('type') : 'mysql';
			$d = ['type' => $ty, 'host' => trim(nu_post('host')), 'port' => trim(nu_post('port')),
				'name' => trim(nu_post($ty === 'sqlite' ? 'file' : 'name')), 'user' => trim(nu_post('user')), 'password' => (string)($_POST['password'] ?? ''),
				'trust' => nu_check('trust') === '1', 'create' => nu_check('create') === '1'];
			if ($ty === 'sqlite') { $d['host'] = ''; $d['port'] = ''; $d['user'] = ''; $d['password'] = ''; }
			if ($d['password'] === '' && nu_check('keep_password') === '1') $d['password'] = $S['db']['password'];
			$S['db'] = $d;
			try {
				try {
					$db = NuInstall::connect($d);
				} catch (PDOException $e) {
					if (!$d['create']) throw $e;
					NuInstall::createDatabase($d);
					$db = NuInstall::connect($d);
					$notice = t('ins_db_created', $d['name']);
				}
				$S['detect'] = NuInstall::detect($db);
				if ($action === 'test') { $notice = trim($notice . ' ' . t('ins_db_ok')); break; }
				$go('content');
			} catch (Throwable $e) {
				$errors['_'] = t('ins_err_connect') . ' ' . $e->getMessage();
			}
			break;

		case 'content':
			$prevDump = $S['content']['dump'] ?? null;
			$choice = in_array(nu_post('choice'), ['nubuilder', 'upload'], true) ? nu_post('choice') : 'nunext';
			// a file chosen (uploaded or picked from _install/) or its Check pressed means the dump – also when the radio stayed on the default
			// (the page's script switches it; without it, and the script clears the file when another choice is ticked)
			if ($S['db']['type'] !== 'sqlsrv' && ($action === 'check_dump' || ($_FILES['dump']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
				|| nu_post('dump_pick') !== '')) $choice = 'upload';
			$S['content'] = ['choice' => $choice, 'confirm_other' => nu_check('confirm_other') === '1', 'dump' => $prevDump];
			// nubuilder4.sql of any 4.x version: uploaded here or copied into _install/ – checked now and again before the import
			if ($S['content']['choice'] === 'upload' && $S['db']['type'] !== 'sqlsrv') {
				$path = null;
				$upErr = '';
				if (($_FILES['dump']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) [$path, $upErr] = NuInstall::storeUpload($_FILES['dump']);
				elseif (($pick = nu_post('dump_pick')) !== '' && isset(NuInstall::dumpCandidates()[$pick])) $path = NuInstall::dumpCandidates()[$pick];
				if ($upErr !== '') { $errors['dump'] = $upErr; break; }
				if ($path !== null) {
					$chk = NuInstall::checkDumpFile($path, (string)$S['db']['type']);
					if (!$chk['ok']) { $errors['dump'] = $chk['error']; $S['content']['dump'] = null; break; }
					$S['content']['dump'] = ['file' => $chk['file'], 'name' => str_starts_with(basename($path), 'upload-') ? (string)($_FILES['dump']['name'] ?? basename($path)) : basename($path),
						'tables' => $chk['tables'], 'forms' => $chk['forms'], 'size' => $chk['size'], 'mtime' => $chk['mtime'] ?? 0, 'views' => $chk['views'] ?? [], 'unfinished' => !empty($chk['unfinished']),
						'views_blocked' => NuInstallPage::viewsBlocked($S['db'], $chk['views'] ?? [])];
					if ($action === 'check_dump') break;
				}
				if ($action === 'check_dump') { $errors['dump'] = t('ins_dump_err_none'); break; }
				if (empty($S['content']['dump']) || !is_file((string)$S['content']['dump']['file'])) { $errors['dump'] = t('ins_dump_err_none'); break; }
				// views the database user may not create: left out of the import – only with the tick
				$S['content']['skip_views'] = nu_check('skip_views') === '1';
				if (!empty($S['content']['dump']['views_blocked']) && !$S['content']['skip_views']) { $errors['skip_views'] = t('dbr_err_views'); break; }
			}
			if (isset($_POST['nub_path'])) {                       // nuBuilder folder for nubuilder4.sql (also on the options step)
				$np = rtrim(trim(nu_post('nub_path')), '/\\');
				if ($np !== '' && !NuInstall::nuBuilderPath($np)) { $errors['nub_path'] = t('ins_err_nub_path'); break; }
				$S['opt']['nub_path'] = $np;
			}
			if ($action === 'check') { if ($S['opt']['nub_path'] !== '' && is_file($S['opt']['nub_path'] . '/nubuilder4.sql')) $S['content']['choice'] = 'nubuilder'; break; }
			if ($S['content']['choice'] === 'nubuilder' && !is_file($S['opt']['nub_path'] . '/nubuilder4.sql')) $S['content']['choice'] = 'nunext';
			if (($S['detect']['kind'] ?? '') === 'other' && !$S['content']['confirm_other']) { $errors['confirm_other'] = t('ins_err_confirm_other'); break; }
			// existing nuBuilder Forte database: a backup must be confirmed, the integrity check's problems need the tick
			if (($S['detect']['kind'] ?? '') === 'nubuilder') {
				$S['content']['backup_ack'] = nu_check('backup_ack') === '1';
				if (!$S['content']['backup_ack']) { $errors['backup_ack'] = t('ins_backup_needed'); break; }
				$S['content']['ic_ack'] = nu_check('integrity_ack') === '1';
				if (NuInstallPage::integrity($S)['errors'] && !$S['content']['ic_ack']) { $errors['_'] = t('ic_ack_needed'); break; }
				// older than nuBuilder Forte 4.9: brought to 4.9's structure on Install – only with the tick
				$S['content']['upgrade_ack'] = nu_check('upgrade_ack') === '1';
				if (!empty($S['detect']['old']) && !$S['content']['upgrade_ack']) { $errors['upgrade_ack'] = t('ins_up49_needed'); break; }
			}
			$go('admin');

		case 'admin':
			$a = ['user' => trim(nu_post('user')), 'password' => (string)($_POST['password'] ?? ''), 'email' => trim(nu_post('email')), 'twofa' => nu_check('twofa') === '1'];
			$keep = $a['password'] === '' && nu_check('keep_password') === '1';
			if ($keep) $a['password'] = $S['admin']['password'];
			if (!preg_match('/^[A-Za-z0-9._@\-]{3,50}$/', $a['user'])) $errors['user'] = t('ins_err_admin_user');
			if (strlen($a['password']) < 10) $errors['password'] = t('ins_err_admin_pw');
			elseif (!$keep && $a['password'] !== (string)($_POST['password2'] ?? '')) $errors['password2'] = t('ins_err_admin_pw2');
			if ($a['email'] !== '' && !filter_var($a['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = t('ins_err_email');
			if ($a['twofa'] && $a['email'] === '') $errors['email'] = t('ins_err_twofa_email');
			$S['admin'] = $a;
			if (!$errors) $go('options');
			break;

		case 'options':
			$o = ['base_url' => rtrim(trim(nu_post('base_url')), '/'), 'timezone' => nu_post('timezone'), 'timeout' => (int)nu_post('timeout'),
				'nub_path' => trim(nu_post('nub_path')), 'shared' => nu_check('shared') === '1',
				'langs' => array_values(array_intersect(array_keys(NU_LANGS), array_map('strval', is_array($_POST['langs'] ?? null) ? $_POST['langs'] : [])))];
			if (!$o['langs']) $errors['langs'] = t('ins_err_langs');
			if ($o['base_url'] !== '' && !preg_match('#^https?://[^\s"\'<>]+$#', $o['base_url'])) $errors['base_url'] = t('ins_err_url');
			if (!in_array($o['timezone'], timezone_identifiers_list(), true)) $errors['timezone'] = t('ins_err_timezone');
			if ($o['timeout'] < 5 || $o['timeout'] > 1440) $errors['timeout'] = t('ins_err_timeout');
			if ($o['nub_path'] !== '' && !NuInstall::nuBuilderPath($o['nub_path'])) $errors['nub_path'] = t('ins_err_nub_path');
			if ($o['shared'] && $o['nub_path'] === '') $errors['shared'] = t('ins_err_shared');
			$S['opt'] = $o;
			$S['opt_langs_set'] = true;                               // chosen by the user: the language of the wizard no longer changes them
			if (!$errors) $go('libs');
			break;

		// library packs (core/nulibs.php): zips copied into _install/ or _update/ and the GitHub release "libraries";
		// the ticked ones are installed after nuconfig.php is written (nu_install_finish)
		case 'libs':
			if ($action === 'gh') { $S['libs_gh'] = NuLibs::ghCheck(NuGitHub::DEFAULT_REPO, false); break; }
			if ($action === 'rescan') break;
			$S['libs'] = array_values(array_filter(array_intersect(array_map('strval', (array)($_POST['slots'] ?? [])), array_keys(NuLibs::SLOTS)),
				static fn($sl) => NuLibs::forDb($sl, (string)($S['db']['type'] ?? 'mysql'))));          // phpMyAdmin not on SQL Server
			$S['libs_set'] = true;
			$go('summary');

		case 'summary':
			if ($action === 'download' && $S['pending_config']) {
				header('Content-Type: application/octet-stream');
				header('Content-Disposition: attachment; filename="nuconfig.php"');
				echo $S['pending_config'];
				exit;
			}
			if ($action === 'recheck') {
				if (NuInstall::validConfig(NuInstall::configPath())) { $done = NuInstallPage::finish($S); break; }
				$errors['_'] = t('ins_err_still_missing', NuInstall::configPath());
				break;
			}
			// a dump imported in steps (nuinstall.js, before Install): a large dump in one request may meet the web server's time limit
			// (a 503 after a minute on some hosts). Each step imports for about NuDbReset::JOB_SECONDS and remembers where it stopped;
			// Install then skips the import (import_done for this file) and does the rest as usual.
			if ($action === 'import_slice') {
				try {
					if (($S['content']['choice'] ?? '') !== 'upload' || ($S['db']['type'] ?? '') === 'sqlsrv') throw new RuntimeException('not a dump');
					$f = (string)($S['content']['dump']['file'] ?? '');
					clearstatcache(true, $f);
					if (!is_file($f) || filesize($f) !== (int)($S['content']['dump']['size'] ?? -1) || filemtime($f) !== (int)($S['content']['dump']['mtime'] ?? -1))
						throw new RuntimeException(t('ins_dump_err_none'));
					$d = $S['db'];
					$imp = (array)($S['import'] ?? []);
					if (($imp['file'] ?? '') !== $f) {                          // the first step: the database must be empty (or confirmed)
						try { $db = NuInstall::connect($d); } catch (PDOException $e) {
							if (!$d['create']) throw $e;
							NuInstall::createDatabase($d);
							$db = NuInstall::connect($d);
						}
						$det = NuInstall::detect($db);
						if (!($det['kind'] === 'empty' || ($det['kind'] === 'other' && $S['content']['confirm_other']))) throw new RuntimeException(t('ins_err_install') . ' ' . $det['kind']);
						$imp = ['file' => $f, 'st' => [], 'done' => false];
					} else {
						$db = NuInstall::connect($d);
					}
					if (empty($imp['done'])) {
						$max = (int)nu_ini_get('max_execution_time');
						nu_time_limit(max(60, $max));
						$until = microtime(true) + ($max > 0 ? min(NuDbReset::JOB_SECONDS, max(3, intdiv($max, 3))) : NuDbReset::JOB_SECONDS);
						$st = (array)$imp['st'];
						$db->exec('SET FOREIGN_KEY_CHECKS = 0');
						try {
							$imp['done'] = NuSqlImport::slice($db, $f, $st, $until, true);
						} finally {
							$imp['st'] = $st;
							try { $db->exec('SET FOREIGN_KEY_CHECKS = 1'); } catch (Throwable $ig) { nu_ignored($ig, 'session ends with the request'); }
						}
					}
					$S['import'] = $imp;
					nu_json(['ok' => true, 'done' => (bool)$imp['done'], 'off' => (int)($imp['st']['off'] ?? 0), 'size' => (int)$S['content']['dump']['size'],
						'n' => (int)($imp['st']['n'] ?? 0)]);
				} catch (Throwable $e) {
					error_log('nuBuilder Next install, import step: ' . $e->getMessage());
					nu_json(['ok' => false, 'error' => $e->getMessage()]);
				}
			}
			if ($action !== 'install') break;
			try {
				nu_time_limit(600);
				$d = $S['db'];
				try {
					$db = NuInstall::connect($d);
				} catch (PDOException $e) {
					if (!$d['create']) throw $e;
					NuInstall::createDatabase($d);
					$db = NuInstall::connect($d);
				}
				$det = NuInstall::detect($db);
				$f0 = (string)($S['content']['dump']['file'] ?? '');
				$stepped = ($S['content']['choice'] ?? '') === 'upload' && !empty($S['import']['done']) && ($S['import']['file'] ?? '') === $f0 && $f0 !== '';
				if ($stepped) $det = ['kind' => 'empty'] + $det;               // imported in steps just now: the tables are the dump's own
				if ($det['kind'] === 'nubuilder' && empty($S['content']['backup_ack'])) throw new RuntimeException(t('ins_backup_needed'));   // checked again
				if ($det['kind'] === 'nubuilder' && NuInstallPage::integrity($S)['errors'] && empty($S['content']['ic_ack'])) throw new RuntimeException(t('ic_ack_needed'));   // checked again
				if ($det['kind'] === 'nubuilder' && !empty($det['old']) && empty($S['content']['upgrade_ack'])) throw new RuntimeException(t('ins_up49_needed'));
				$S['detect'] = $det;
				$imported = 0;
				if ($det['kind'] === 'empty' || ($det['kind'] === 'other' && $S['content']['confirm_other'])) {
					if ($stepped) {
						$imported = (int)($S['import']['st']['n'] ?? 0);
						$S['skipped'] = array_values((array)($S['import']['st']['skipped'] ?? []));
						$S['skipped_sql'] = (array)($S['import']['st']['skipped_sql'] ?? []);
						$S['changed'] = (array)($S['import']['st']['changed'] ?? []);
					} elseif ($S['content']['choice'] === 'upload' && $db->type !== 'sqlsrv') {
						$f = (string)($S['content']['dump']['file'] ?? '');
						clearstatcache(true, $f);
						$same = is_file($f) && filesize($f) === (int)($S['content']['dump']['size'] ?? -1) && filemtime($f) === (int)($S['content']['dump']['mtime'] ?? -1);
						$chk = !is_file($f) ? ['ok' => false, 'error' => t('ins_dump_err_none')]
							: ($same ? ['ok' => true] : NuInstall::checkDump(NuSqlImport::statements($f), true, true, false, $db->type));   // unchanged since the check: not read twice
						if (!$chk['ok']) throw new RuntimeException($chk['error']);              // checked again: the file may have been replaced
						$imported += NuSqlImport::run($db, $f, null, true);                      // streamed: a dump of any size
						$S['skipped'] = NuSqlImport::$skipped;
						$S['skipped_sql'] = NuSqlImport::$skippedSql;
						$S['changed'] = NuSqlImport::$changed;
					} else {
						foreach (NuInstall::schemaFiles($S['content']['choice'], $db->type, $S['opt']['nub_path'] ?: null) as $f) $imported += NuInstall::importFile($db, $f);
					}
					// a nubuilder4.sql of an older 4.x version gets the structure of 4.9 (a 4.9 dump stays as it is)
					if ($S['content']['choice'] !== 'nunext' && $db->type !== 'sqlsrv') $S['upgraded'] = NuInstall::upgradeTo49($db);
					try { NuSettings::create($db); } catch (Throwable $e) { error_log('nuBuilder Next install, settings table: ' . $e->getMessage()); }   // nuBuilder's settings (zzzzsys_config)
				}
				if ($det['kind'] === 'nubuilder' && !empty($det['old'])) {         // an existing database of nuBuilder Forte before 4.9
					$up = NuInstall::upgradeExisting($db);
					$S['upgraded'] = $up;
					$imported += $up['statements'];
				}
				$S['imported'] = $imported;
				$cfg = NuInstall::buildConfig($S);
				if (!NuInstall::writeConfig($cfg)) {
					$S['pending_config'] = $cfg;              // write it yourself: download / copy, then "Check again"
					break;
				}
				$done = NuInstallPage::finish($S);
			} catch (Throwable $e) {
				error_log('nuBuilder Next install: ' . $e->getMessage());
				$errors['_'] = t('ins_err_install') . ' ' . $e->getMessage();
			}
			break;
	}
}




// ------------------------------------------------------------------ view
$title = t('ins_title');
$reqs = NuInstall::requirements();
$err = static fn(string $k) => isset($errors[$k]) ? ' is-invalid' : '';
$fb = static fn(string $k) => isset($errors[$k]) ? '<div class="invalid-feedback">' . h($errors[$k]) . '</div>' : '';
// required fields: a red star after the label (screen readers: the required attribute), a legend above the fields
$req = ' <span class="text-danger" aria-hidden="true" title="' . h(t('val_legend_required')) . '">*</span>';
$reqLegend = '<p class="small text-body-secondary mb-3"><span class="text-danger" aria-hidden="true">*</span> ' . h(t('val_legend_required')) . '</p>';
NuBranding::$off = true;                              // no branding in the installer (database not ready)
nu_head($title, nu_ts_head());   // time zone: searchable
?>
<body class="nu-center nu-login">
<main class="nu-install">
	<div class="d-flex justify-content-between align-items-center gap-2 mb-3">
		<div class="d-flex align-items-center gap-2"><?= nu_brand_logo() ?><span class="small text-body-secondary"><?= h(NU_VERSION) ?></span></div>
		<div class="d-flex gap-2"><?php nu_theme_menu(); ?><?php nu_lang_menu(); ?></div>
	</div>
	<?php if (!isset($done) && !function_exists('sodium_crypto_sign_verify_detached')):   // library packs / updates cannot be checked
		$iniFile = ($S && !empty($S['auth'])) ? (string)(php_ini_loaded_file() ?: 'php.ini') : 'php.ini'; ?>
		<div class="alert alert-warning small mb-3" role="note" id="insSodium">
			<div class="fw-semibold mb-1"><i class="bi bi-shield-exclamation me-1" aria-hidden="true"></i><?= h(t('ins_sodium_title')) ?></div>
			<p class="mb-2"><?= h(t('ins_sodium_text')) ?></p>
			<ol class="mb-0 ps-3"><li><?= h(t('ins_sodium_s1', $iniFile)) ?></li><li><?= h(t('ins_sodium_s2')) ?></li><li><?= h(t('ins_sodium_s3')) ?></li></ol>
		</div>
	<?php endif; ?>
	<?php if (!isset($done)): ?>
		<ol class="nuInsSteps mb-3" aria-label="<?= h(t('ins_progress')) ?>">
			<?php foreach (NU_INS_STEPS as $i => $s):
				$cur = $s === $step; $can = $S && $S['auth'] && $i <= $S['reached']; ?>
				<li class="<?= $cur ? 'active' : ($i < (int)array_search($step, NU_INS_STEPS, true) ? 'done' : '') ?>"<?= $cur ? ' aria-current="step"' : '' ?>>
					<?php if ($can && !$cur): ?><a href="<?= h(nu_url('install', ['step' => $s])) ?>"><?= h(t('ins_step_' . $s)) ?></a><?php else: ?><span><?= h(t('ins_step_' . $s)) ?></span><?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	<?php endif; ?>
	<div class="card shadow-sm border-0">
		<div class="card-body p-4">
		<?php if (isset($errors['_'])): ?><div class="alert alert-danger small text-break"><?= h($errors['_']) ?></div><?php endif; ?>
		<?php if ($notice !== ''): ?><div class="alert alert-success small" id="insNotice"><?= h($notice) ?></div><?php endif; ?>

		<?php if (isset($done)): ?>
			<!-- ================================================================ done -->
			<div class="text-center py-2" id="insDone">
				<i class="bi <?= $done['error'] === '' ? 'bi-check-circle text-success' : 'bi-exclamation-triangle text-warning' ?> display-5"></i>
				<h1 class="h4 mt-2"><?= h(t($done['error'] === '' ? 'ins_done_title' : 'ins_done_part')) ?></h1>
				<p class="text-body-secondary"><?= h(t('ins_done_text', $done['admin'])) ?></p>
				<?php if ($done['imported']): ?><p class="small mb-1"><?= h(t('ins_done_imported', $done['imported'])) ?></p><?php endif; ?>
				<?php if (!empty($done['skipped'])): ?><div class="small mb-1 text-warning-emphasis" id="insSkipped"><?= h(t('dbr_done_skipped', count($done['skipped']), implode(', ', $done['skipped']))) ?>
					<?php if (!empty($done['skipped_sql'])): ?><?= nu_skipped_views_box((array)$done['skipped_sql'], 'ins') ?><?php endif; ?></div><?php endif; ?>
				<?= NuInstall::importNotes($done) ?>
				<?php $up = $done['upgraded'] ?? null; if ($up && ($up['tables'] + $up['columns'] + $up['changed'])): ?><p class="small mb-1"
					id="insUpgraded"><?= h(t('ins_done_upgraded', $up['tables'], $up['columns'] + $up['changed'])) ?></p>
					<p class="small text-body-secondary mb-1"><?= h(t('ins_done_upgraded_hint')) ?></p><?php endif; ?>
				<?php if ($done['error'] !== ''): ?><div class="alert alert-warning small text-start"><?= h(t('ins_done_db_warning')) ?> <?= h($done['error']) ?>
					<div class="mt-2"><a class="btn btn-sm btn-primary" id="insAgain" href="<?= h(nu_url('install', ['step' => 'summary'])) ?>"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i><?= h(t('upd_hold_again')) ?></a></div></div><?php endif; ?>
				<?php if (!empty($done['libs'])): ?><ul class="list-unstyled small text-start mx-auto mb-1 nuInsLibsDone" id="insLibsDone">
					<?php foreach ($done['libs'] as [$lt, $lvv, $lok, $lerr]): ?><li><i class="bi <?= $lok ? 'bi-check-circle text-success' : 'bi-x-circle text-danger' ?> me-1"></i><?= h($lok ? t('ins_libs_done', $lt, $lvv) : t('ins_libs_failed', $lt, $lerr)) ?></li><?php endforeach; ?>
				</ul><?php endif; ?>
				<a class="btn btn-primary btn-lg my-3" href="<?= h(nu_url('login')) ?>"><i class="bi bi-box-arrow-in-right me-1"></i><?= h(t('ins_login')) ?></a>
			</div>
			<h2 class="h6"><?= h(t('ins_next_title')) ?></h2>
			<ul class="small mb-0">
				<li><?= h(t('ins_next_libpacks')) ?></li>
				<li><?= h(t('ins_next_mail')) ?></li>
				<li><?= h(t('ins_next_docs')) ?></li>
				<li><?= h(t('ins_next_backup')) ?></li>
			</ul>

		<?php elseif ($step === 'start'): ?>
			<!-- ================================================================ start -->
			<h1 class="h4"><?= h(t('ins_welcome')) ?></h1>
			<p class="text-body-secondary small"><?= h(t('ins_welcome_text')) ?></p>
			<?php // language of the installation: the wizard's language, the first language to include and the default of the setup wizard ?>
			<form method="get" action="index.php" class="row g-2 align-items-end mb-3" id="insLangForm">
				<input type="hidden" name="p" value="lang"><input type="hidden" name="r" value="p=install&amp;step=start">
				<div class="col-sm-7"><label class="form-label fw-semibold" for="insLang"><?= h(t('ins_lang')) ?></label>
					<select class="form-select js-autosubmit" id="insLang" name="l">
						<?php foreach (nu_lang_choices() as $code => $own): ?><option value="<?= h($code) ?>"
							lang="<?= h($code) ?>"<?= nu_lang_choice() === $code ? ' selected' : '' ?>><?= h($own) ?></option><?php endforeach; ?>
					</select></div>
				<noscript><div class="col-auto"><button class="btn btn-outline-secondary" type="submit"><?= h(t('ok')) ?></button></div></noscript>
			</form>
			<h2 class="h6 mt-3"><?= h(t('ins_server')) ?></h2>
			<?php // server checks (the owner picked mockup A): one summary line, passed checks folded below it, problems always listed
			$clean = static fn(array $r): bool => $r[1] && empty($r[4]);            // passed without a note to read
			$reqRow = static fn(array $r): string => '<i class="bi '
				. ($clean($r) ? 'bi-check-circle text-success' : ($r[3] && !$r[1] ? 'bi-x-circle text-danger' : 'bi-exclamation-circle text-warning')) . '"></i>'
				. '<span class="me-auto text-nowrap">' . h($r[0]) . '</span><span class="text-body-secondary ' . (mb_strlen($r[2]) > 60 ? 'insReqLong' : 'text-end') . '">' . h($r[2]) . '</span>';
			$reqOk = array_values(array_filter($reqs, $clean));
			$reqBad = array_values(array_filter($reqs, static fn($r) => !$clean($r))); ?>
			<div class="list-group small mb-3" id="insReq" data-ok="<?= count($reqOk) ?>" data-bad="<?= count($reqBad) ?>">
				<?php if ($reqOk): ?>
				<details class="list-group-item p-0 insReqFold" id="insReqOk">
					<summary class="d-flex gap-2 align-items-center px-3 py-2"><i class="bi bi-check-circle text-success"></i>
						<span class="me-auto"><?= h($reqBad ? t('ins_req_passed', count($reqOk), count($reqs)) : t('ins_req_all_ok', count($reqs))) ?></span>
						<span class="text-primary text-nowrap insReqMore"><?= h(t('ins_req_show')) ?> <i class="bi bi-chevron-down"></i></span>
						<span class="text-primary text-nowrap insReqLess"><?= h(t('ins_req_hide')) ?> <i class="bi bi-chevron-up"></i></span></summary>
					<ul class="list-unstyled mb-0">
						<?php foreach ($reqOk as $r): ?><li class="d-flex gap-2 px-3 py-2 border-top insReqRow"><?= $reqRow($r) ?></li><?php endforeach; ?>
					</ul>
				</details>
				<?php endif; ?>
				<?php foreach ($reqBad as $r): ?>
					<div class="list-group-item d-flex gap-2 insReqRow <?= $r[3] && !$r[1] ? 'insReqErr list-group-item-danger' : 'insReqWarn list-group-item-warning' ?>"><?= $reqRow($r) ?></div>
				<?php endforeach; ?>
			</div>
			<form method="post" action="<?= h(nu_url('install', ['step' => 'start'])) ?>" novalidate>
				<?= nu_csrf_field() ?><input type="hidden" name="action" value="next">
				<?php if ($needsToken && !$S['auth']): ?>
					<?php if ($token !== null): ?>
						<label class="form-label fw-semibold" for="token"><?= h(t('ins_token')) ?><?= $req ?></label>
						<p class="small text-body-secondary mb-2"><?= h(t('ins_token_hint')) ?> <code class="text-break"><?= h(NuInstall::tokenFile()) ?></code></p>
						<input class="form-control font-monospace<?= $err('token') ?>" id="token" name="token" autocomplete="off" spellcheck="false" autofocus required><?= $fb('token') ?>
						<p class="small text-body-secondary mt-2 mb-0" id="insAllowAlt"><?= h(t('ins_allow_alt')) ?> <code class="text-break"><?= h(NU_ROOT . '/install.allow') ?></code></p>
					<?php else: ?>
						<div class="alert alert-info small<?= isset($errors['token']) ? ' border-danger' : '' ?>"><?= h(t('ins_allow_hint')) ?> <code class="text-break"><?= h(NU_ROOT . '/install.allow') ?></code></div>
						<?php if (isset($errors['token'])): ?><div class="text-danger small mb-2"><?= h($errors['token']) ?></div><?php endif; ?>
					<?php endif; ?>
				<?php endif; ?>
				<div class="d-flex mt-3"><button class="btn btn-primary" type="submit"
					id="insNext"<?= NuInstall::requirementsOk() ? '' : ' disabled' ?>><?= h(t('ins_start')) ?> <i class="bi bi-arrow-right"></i></button></div>
			</form>

		<?php elseif ($step === 'db'): $d = $S['db']; ?>
			<!-- ================================================================ database -->
			<h1 class="h4"><?= h(t('ins_step_db')) ?></h1>
			<p class="text-body-secondary small"><?= h(t($S['from_nub'] ? 'ins_db_from_nub' : 'ins_db_text')) ?></p>
			<form method="post" action="<?= h(nu_url('install', ['step' => 'db'])) ?>" id="insDbForm" novalidate>
				<?= nu_csrf_field() ?>
				<?= $reqLegend ?>
				<div class="row g-3">
					<div class="col-sm-5"><label class="form-label" for="type"><?= h(t('ins_db_type')) ?></label>
						<select class="form-select" id="type" name="type">
							<option value="mysql"<?= $d['type'] === 'mysql' ? ' selected' : '' ?>>MySQL / MariaDB</option>
							<option value="sqlsrv"<?= $d['type'] === 'sqlsrv' ? ' selected' : '' ?><?= extension_loaded('pdo_sqlsrv') ? '' : ' disabled' ?>>Microsoft SQL Server</option>
							<option value="sqlite"<?= $d['type'] === 'sqlite' ? ' selected' : '' ?><?= extension_loaded('pdo_sqlite') ? '' : ' disabled' ?>><?= h(t('ins_db_sqlite')) ?></option>
						</select></div>
					<?php $sqFile = $d['type'] === 'sqlite' && $d['name'] !== '' ? $d['name'] : NuInstall::sqliteDefault(); ?>
					<div class="col-sm-7 insSqliteOnly"><label class="form-label" for="dbfile"><?= h(t('ins_db_file')) ?><?= $req ?></label><?= nu_info_tip(t('ins_db_file_tip'), 'ms-1', true, '', 'install-sqlite') ?>
						<input class="form-control font-monospace" id="dbfile" name="file" value="<?= h($sqFile) ?>" spellcheck="false">
						<div class="form-text text-warning-emphasis<?= NuInstall::sqliteInWeb($sqFile) ? '' : ' d-none' ?>" id="insSqliteWeb"><i class="bi bi-exclamation-triangle me-1"></i><?= h(t('ins_db_file_web')) ?></div></div>
					<div class="col-sm-5 insServerOnly"><label class="form-label" for="host"><?= h(t('ins_db_host')) ?><?= $req ?></label><input class="form-control" id="host"
						name="host" value="<?= h($d['host']) ?>" required></div>
					<div class="col-sm-2 insServerOnly"><label class="form-label" for="port"><?= h(t('ins_db_port')) ?></label><input class="form-control" id="port" name="port"
						inputmode="numeric" value="<?= h($d['port']) ?>"></div>
					<div class="col-sm-4 insServerOnly"><label class="form-label" for="name"><?= h(t('ins_db_name')) ?><?= $req ?></label><input class="form-control" id="name"
						name="name" value="<?= h($d['name']) ?>" required></div>
					<div class="col-sm-4 insServerOnly"><label class="form-label" for="user"><?= h(t('ins_db_user')) ?></label><input class="form-control" id="user" name="user"
						value="<?= h($d['user']) ?>" autocomplete="off"></div>
					<div class="col-sm-4 insServerOnly"><label class="form-label" for="password"><?= h(t('ins_db_password')) ?></label>
						<input class="form-control" type="password" id="password" name="password" autocomplete="new-password" placeholder="<?= $d['password'] !== '' ? '••••••••' : '' ?>">
						<?php if ($d['password'] !== ''): ?><input type="hidden" name="keep_password" value="1"><div class="form-text"><?= h(t('ins_keep_password')) ?></div><?php endif; ?></div>
					<div class="col-12 d-flex flex-wrap gap-4">
						<div class="form-check"><input class="form-check-input" type="checkbox" id="create" name="create"
							value="1"<?= $d['create'] ? ' checked' : '' ?>><label class="form-check-label" for="create"><?= h(t('ins_db_create')) ?></label></div>
						<div class="form-check insMssqlOnly"><input class="form-check-input" type="checkbox" id="trust" name="trust"
							value="1"<?= $d['trust'] ? ' checked' : '' ?>><label class="form-check-label" for="trust"><?= h(t('ins_db_trust')) ?></label></div>
					</div>
				</div>
				<?php if ($S['detect']): $k = $S['detect']['kind']; ?>
					<div class="small mt-3 text-body-secondary"
						id="insDetect"><i class="bi bi-info-circle me-1"></i><?= h(t('ins_detect_' . $k, $S['detect']['tables'], $S['detect']['forms'], $S['detect']['users'])) ?></div>
				<?php endif; ?>
				<div class="d-flex flex-wrap gap-2 mt-4">
					<button class="btn btn-outline-secondary" type="submit" name="action" value="back" formnovalidate><i class="bi bi-arrow-left"></i> <?= h(t('ins_back')) ?></button>
					<button class="btn btn-primary" type="submit" name="action" value="next" id="insNext"><?= h(t('ins_next')) ?> <i class="bi bi-arrow-right"></i></button>
					<button class="btn btn-outline-primary" type="submit" name="action" value="test" id="insTest"><?= h(t('ins_db_test')) ?></button>
				</div>
			</form>

		<?php elseif ($step === 'content'): $det = $S['detect'] ?? ['kind' => 'empty', 'tables' => 0, 'forms' => 0, 'users' => 0]; $nubSql = $S['opt']['nub_path'] !== '' && is_file($S['opt']['nub_path'] . '/nubuilder4.sql') && $S['db']['type'] !== 'sqlsrv'; ?>
			<!-- ================================================================ content -->
			<h1 class="h4"><?= h(t('ins_step_content')) ?></h1>
			<form method="post" action="<?= h(nu_url('install', ['step' => 'content'])) ?>" enctype="multipart/form-data" novalidate id="insContentForm"
				data-busy-up="<?= h(t('ins_dump_uploading')) ?>" data-busy-check="<?= h(t('ins_dump_checking')) ?>" data-busy-hint="<?= h(t('ins_dump_busy_hint')) ?>">
				<?= nu_csrf_field() ?>
				<?php if ($det['kind'] === 'nubuilder'): $icR = NuInstallPage::integrity($S); ?>
					<div class="alert alert-success" id="insKind"><i class="bi bi-database-check me-1"></i><?= h(t('ins_content_nubuilder', $det['forms'], $det['users'])) ?></div>
					<input type="hidden" name="choice" value="nunext">
					<div class="alert alert-warning" id="insBackup"><div class="fw-semibold mb-1"><i class="bi bi-shield-exclamation me-1"></i><?= h(t('ins_backup_title')) ?></div>
						<div class="small mb-2"><?= h(t('ins_backup_text')) ?></div>
						<div class="form-check mb-0"><input type="hidden" name="backup_ack" value="0"><input class="form-check-input<?= $err('backup_ack') ?>"
							type="checkbox" name="backup_ack" value="1" id="insBackupAck"<?= !empty($S['content']['backup_ack']) ? ' checked' : '' ?>>
							<label class="form-check-label fw-semibold" for="insBackupAck"><?= h(t('ins_backup_ack')) ?></label><?= $fb('backup_ack') ?></div>
					</div>
					<?php if (!empty($det['old'])): ?>
					<div class="alert alert-warning" id="insUpgrade49"><div class="fw-semibold mb-1"><i class="bi bi-arrow-up-circle me-1"></i><?= h(t('ins_up49_title')) ?></div>
						<div class="small mb-2"><?= h(t('ins_up49_text', $det['old'])) ?></div>
						<div class="form-check mb-0"><input type="hidden" name="upgrade_ack" value="0"><input class="form-check-input<?= $err('upgrade_ack') ?>"
							type="checkbox" name="upgrade_ack" value="1" id="insUpgradeAck"<?= !empty($S['content']['upgrade_ack']) ? ' checked' : '' ?>>
							<label class="form-check-label fw-semibold" for="insUpgradeAck"><?= h(t('ins_up49_ack')) ?></label><?= $fb('upgrade_ack') ?></div>
					</div>
					<?php endif; ?>
					<div class="border rounded p-3 mb-3<?= $icR['errors'] ? ' border-danger' : '' ?>" id="insIntegrity">
						<div class="fw-semibold small mb-2"><i class="bi bi-clipboard2-pulse me-1"></i><?= h(t('ic_title')) ?><?= NuListView::infoTip(t('ic_tip')) ?></div>
						<?= NuIntegrity::html($icR, 'insContentForm') ?>
					</div>
				<?php else: ?>
					<div class="alert <?= $det['kind'] === 'other' ? 'alert-warning' : 'alert-info' ?>" id="insKind"><?= h(t('ins_content_' . $det['kind'], $det['tables'])) ?></div>
					<div class="form-check mb-2"><input class="form-check-input" type="radio" name="choice" id="choice_nub"
						value="nubuilder"<?= $S['content']['choice'] === 'nubuilder' && $nubSql ? ' checked' : '' ?><?= $nubSql ? '' : ' disabled' ?>>
						<label class="form-check-label"
							for="choice_nub"><b><?= h(t('ins_choice_nubuilder')) ?></b><br><span class="small text-body-secondary"><?= h($nubSql ? t('ins_choice_nubuilder_hint') : t('ins_choice_nubuilder_missing')) ?></span></label></div>
					<div class="form-check mb-2"><input class="form-check-input" type="radio" name="choice" id="choice_nn" value="nunext"<?= $S['content']['choice'] === 'nunext' || !$nubSql ? ' checked' : '' ?>>
						<label class="form-check-label" for="choice_nn"><b><?= h(t('ins_choice_nunext')) ?></b><br><span class="small text-body-secondary"><?= h(t('ins_choice_nunext_hint')) ?></span></label></div>
					<div class="input-group input-group-sm has-validation mt-1 mb-3 ms-4 insNubPath">
						<span class="input-group-text"><?= h(t('ins_opt_nub')) ?></span>
						<input class="form-control<?= $err('nub_path') ?>" id="nub_path" name="nub_path" value="<?= h($S['opt']['nub_path']) ?>"
							placeholder="<?= h(dirname(NU_ROOT)) ?>" aria-label="<?= h(t('ins_opt_nub')) ?>">
						<button class="btn btn-outline-secondary" type="submit" name="action" value="check" formnovalidate id="insCheckNub"><?= h(t('ins_check')) ?></button><?= $fb('nub_path') ?>
					</div>
					<?php $isMy = $S['db']['type'] !== 'sqlsrv'; $dumps = $isMy ? NuInstall::dumpCandidates() : []; $cd = $S['content']['dump'] ?? null; ?>
					<div class="form-check mb-2"><input class="form-check-input" type="radio" name="choice" id="choice_up"
						value="upload"<?= $S['content']['choice'] === 'upload' && $isMy ? ' checked' : '' ?><?= $isMy ? '' : ' disabled' ?>>
						<label class="form-check-label"
							for="choice_up"><b><?= h(t('ins_choice_upload')) ?></b><br><span class="small text-body-secondary"><?= h($isMy ? t('ins_choice_upload_hint', (string)nu_ini_get('upload_max_filesize')) : t('ins_choice_upload_mssql')) ?></span></label></div>
					<?php if ($isMy): ?>
					<div class="ms-4 mb-3 insDump" id="insDump">
						<?php if ($cd): ?><div class="alert alert-success small py-2 mb-2"
							id="insDumpOk"><i class="bi bi-file-earmark-check me-1"></i><?= h(t('ins_dump_ok', $cd['name'], $cd['tables'], $cd['forms'])) ?></div><?php endif; ?>
						<?php if ($cd && !empty($cd['unfinished'])): ?><div class="alert alert-warning small py-2 mb-2" id="insUnfinished"><i class="bi bi-exclamation-triangle me-1"></i><?= h(t('ins_dump_unfinished')) ?></div><?php endif; ?>
						<?php if ($cd && !empty($cd['views_blocked'])): ?>
						<div class="alert alert-warning small py-2 mb-2" id="insViewsWarn">
							<p class="fw-semibold mb-1"><?= h(t('dbr_views_title', count($cd['views']))) ?></p>
							<p class="mb-1"><?= h(t('dbr_views_text')) ?></p>
							<p class="mb-2 text-break"><?= h(implode(', ', $cd['views'])) ?></p>
							<div class="form-check mb-0"><input type="hidden" name="skip_views" value="0"><input class="form-check-input<?= $err('skip_views') ?>" type="checkbox"
								name="skip_views" value="1" id="insSkipViews"<?= !empty($S['content']['skip_views']) ? ' checked' : '' ?>>
								<label class="form-check-label fw-semibold" for="insSkipViews"><?= h(t('dbr_views_ack')) ?></label><?= $fb('skip_views') ?></div>
						</div>
						<?php endif; ?>
						<div class="input-group input-group-sm has-validation">
							<input class="form-control<?= $err('dump') ?>" type="file" id="dump" name="dump" accept=".sql,.gz,.zip" aria-label="<?= h(t('ins_choice_upload')) ?>">
							<button class="btn btn-outline-secondary" type="submit" name="action" value="check_dump" id="insCheckDump"><?= h(t('ins_check')) ?></button><?= $fb('dump') ?>
						</div>
						<?php if ($dumps): ?>
							<label class="form-label small mt-2 mb-1" for="dump_pick"><?= h(t('ins_dump_pick')) ?></label>
							<select class="form-select form-select-sm" id="dump_pick" name="dump_pick"><option value="">–</option>
								<?php foreach ($dumps as $dn => $dp): ?><option value="<?= h($dn) ?>"><?= h($dn) ?> (<?= h(NuFile::size((int)@filesize($dp))) ?>)</option><?php endforeach; ?></select>
						<?php else: ?>
							<div class="form-text"><?= h(t('ins_dump_folder', '_install/')) ?></div>
						<?php endif; ?>
					</div>
					<?php endif; ?>
					<?php if ($det['kind'] === 'other'): ?>
						<div class="form-check mt-3"><input class="form-check-input<?= $err('confirm_other') ?>" type="checkbox" id="confirm_other" name="confirm_other"
							value="1"<?= $S['content']['confirm_other'] ? ' checked' : '' ?>>
							<label class="form-check-label" for="confirm_other"><?= h(t('ins_confirm_other')) ?></label><?= $fb('confirm_other') ?></div>
					<?php endif; ?>
				<?php endif; ?>
				<div class="d-flex flex-wrap gap-2 mt-4">
					<button class="btn btn-outline-secondary" type="submit" name="action" value="back" formnovalidate><i class="bi bi-arrow-left"></i> <?= h(t('ins_back')) ?></button>
					<button class="btn btn-primary" type="submit" name="action" value="next" id="insNext"><?= h(t('ins_next')) ?> <i class="bi bi-arrow-right"></i></button>
				</div>
			</form>

		<?php elseif ($step === 'admin'): $a = $S['admin']; ?>
			<!-- ================================================================ administrator -->
			<h1 class="h4"><?= h(t('ins_step_admin')) ?></h1>
			<p class="text-body-secondary small"><?= h(t('ins_admin_text')) ?></p>
			<form method="post" action="<?= h(nu_url('install', ['step' => 'admin'])) ?>" novalidate>
				<?= nu_csrf_field() ?>
				<div class="row g-3">
					<div class="col-12"><?= $reqLegend ?></div>
					<div class="col-sm-6"><label class="form-label"
						for="user"><?= h(t('ins_admin_user')) ?><?= $req ?></label><input class="form-control<?= $err('user') ?>" id="user" name="user"
						value="<?= h($a['user']) ?>" autocomplete="username" required><?= $fb('user') ?></div>
					<div class="col-sm-6"><label class="form-label"
						for="email"><?= h(t('ins_admin_email')) ?><span id="insEmailReq"<?= $a['twofa'] ? '' : ' hidden' ?>><?= $req ?></span></label><input class="form-control<?= $err('email') ?>"
						type="email" id="email" name="email" value="<?= h($a['email']) ?>"<?= $a['twofa'] ? ' required' : '' ?>><?= $fb('email') ?></div>
					<div class="col-sm-6"><label class="form-label" for="password"><?= h(t('ins_admin_password')) ?><?= $a['password'] === '' ? $req : '' ?></label>
						<input class="form-control<?= $err('password') ?>" type="password" id="password" name="password" autocomplete="new-password"
							minlength="10"<?= $a['password'] === '' ? ' required' : '' ?> placeholder="<?= $a['password'] !== '' ? '••••••••' : '' ?>"><?= $fb('password') ?>
						<div class="progress mt-2 insStrength" role="presentation"><div class="progress-bar" id="insStrength"
							data-labels="<?= h(json_encode([t('ins_pw_weak'), t('ins_pw_fair'), t('ins_pw_good'), t('ins_pw_strong')])) ?>"
							data-short="<?= h(t('ins_err_admin_pw')) ?>"></div></div>
						<div class="form-text" id="insStrengthText"><?= h(t('ins_pw_rules')) ?></div>
						<?php if ($a['password'] !== ''): ?><input type="hidden" name="keep_password" value="1"><div class="form-text"><?= h(t('ins_keep_password')) ?></div><?php endif; ?></div>
					<div class="col-sm-6"><label class="form-label" for="password2"><?= h(t('ins_admin_password2')) ?><?= $a['password'] === '' ? $req : '' ?></label>
						<input class="form-control<?= $err('password2') ?>" type="password" id="password2" name="password2"
							autocomplete="new-password"<?= $a['password'] === '' ? ' required' : '' ?>
							data-mismatch="<?= h(t('ins_err_admin_pw2')) ?>"><?= $fb('password2') ?></div>
					<div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="twofa" name="twofa"
						value="1"<?= $a['twofa'] ? ' checked' : '' ?>><label class="form-check-label" for="twofa"><?= h(t('ins_admin_twofa')) ?></label></div></div>
					<div class="col-12 small text-body-secondary"><i class="bi bi-info-circle me-1"></i><?= h(t('ins_admin_plain')) ?></div>
				</div>
				<div class="d-flex flex-wrap gap-2 mt-4">
					<button class="btn btn-outline-secondary" type="submit" name="action" value="back" formnovalidate><i class="bi bi-arrow-left"></i> <?= h(t('ins_back')) ?></button>
					<button class="btn btn-primary" type="submit" name="action" value="next" id="insNext"><?= h(t('ins_next')) ?> <i class="bi bi-arrow-right"></i></button>
				</div>
			</form>

		<?php elseif ($step === 'options'): $o = $S['opt']; ?>
			<!-- ================================================================ options -->
			<h1 class="h4"><?= h(t('ins_step_options')) ?></h1>
			<p class="text-body-secondary small"><?= h(t('ins_options_text')) ?></p>
			<form method="post" action="<?= h(nu_url('install', ['step' => 'options'])) ?>" novalidate>
				<?= nu_csrf_field() ?>
				<?= $reqLegend ?>
				<div class="row g-3">
					<div class="col-12"><label class="form-label" for="base_url"><?= h(t('ins_opt_url')) ?></label><input class="form-control<?= $err('base_url') ?>"
						id="base_url" name="base_url" value="<?= h($o['base_url']) ?>"><?= $fb('base_url') ?>
						<div class="form-text"><?= h(t('ins_opt_url_hint')) ?></div></div>
					<div class="col-sm-8"><label class="form-label" for="timezone"><?= h(t('ins_opt_timezone')) ?><?= $req ?></label>
						<select class="form-select nuListTomSelect<?= $err('timezone') ?>" id="timezone"
							name="timezone"><?php foreach (timezone_identifiers_list() as $tz): ?><option<?= $tz === $o['timezone'] ? ' selected' : '' ?>><?= h($tz) ?></option><?php endforeach; ?></select><?= $fb('timezone') ?></div>
					<div class="col-sm-4"><label class="form-label"
						for="timeout"><?= h(t('ins_opt_timeout')) ?><?= $req ?></label><input class="form-control<?= $err('timeout') ?>" type="number" min="5" max="1440"
						id="timeout" name="timeout" value="<?= (int)$o['timeout'] ?>"><?= $fb('timeout') ?></div>
					<div class="col-12"><label class="form-label" for="nub_path"><?= h(t('ins_opt_nub')) ?></label><input class="form-control<?= $err('nub_path') ?>"
						id="nub_path" name="nub_path" value="<?= h($o['nub_path']) ?>" placeholder="<?= h(dirname(NU_ROOT)) ?>"><?= $fb('nub_path') ?>
						<div class="form-text"><?= h(t('ins_opt_nub_hint')) ?></div></div>
					<div class="col-12"><div class="form-check"><input class="form-check-input<?= $err('shared') ?>" type="checkbox" id="shared" name="shared"
						value="1"<?= $o['shared'] ? ' checked' : '' ?>><label class="form-check-label"
						for="shared"><?= h(t('ins_opt_shared')) ?></label><?= $fb('shared') ?></div></div>
					<?php // languages to include: the welcome e-mail templates are created for these only ?>
					<fieldset class="col-12" id="insLangs"><legend class="form-label fs-6 mb-1"><?= h(t('ins_opt_langs')) ?><?= $req ?><?= nu_info_tip(t('ins_opt_langs_tip')) ?></legend>
						<div class="d-flex flex-wrap gap-3<?= $err('langs') ?>"><?php foreach (NU_LANGS as $lc => [$native]): $lsel = in_array($lc, (array)($o['langs'] ?? []), true); ?>
							<div class="form-check"><input class="form-check-input" type="checkbox" id="lang_<?= h($lc) ?>" name="langs[]"
								value="<?= h($lc) ?>"<?= $lsel ? ' checked' : '' ?>><label class="form-check-label" for="lang_<?= h($lc) ?>"><?= h($native) ?></label></div>
						<?php endforeach; ?></div><?= $fb('langs') ?></fieldset>
				</div>
				<div class="d-flex flex-wrap gap-2 mt-4">
					<button class="btn btn-outline-secondary" type="submit" name="action" value="back" formnovalidate><i class="bi bi-arrow-left"></i> <?= h(t('ins_back')) ?></button>
					<button class="btn btn-primary" type="submit" name="action" value="next" id="insNext"><?= h(t('ins_next')) ?> <i class="bi bi-arrow-right"></i></button>
				</div>
			</form>

		<?php elseif ($step === 'libs'):
			if (!isset($S['libs_gh'])) $S['libs_gh'] = NuLibs::ghCheck(NuGitHub::DEFAULT_REPO, false);       // once per installation; "Look again" below
			$lv = NuLibs::overview(true, $S['libs_gh'], (string)($S['db']['type'] ?? 'mysql')); $lgh = $S['libs_gh']; ?>
			<!-- ================================================================ libraries -->
			<h1 class="h4"><?= h(t('ins_step_libs')) ?></h1>
			<p class="text-body-secondary small"><?= h(t('ins_libs_text')) ?></p>
			<p class="small mb-2"
				id="insLibsGh"><?php if ($lgh['error'] !== ''): ?><i class="bi bi-exclamation-triangle text-warning me-1"></i><?= h(t('ins_libs_gh_off', $lgh['error'])) ?><?php else: ?><i class="bi bi-github me-1"></i><?= h(t('ins_libs_gh_ok', count($lgh['libs']))) ?><?php endif; ?></p>
			<form method="post" action="<?= h(nu_url('install', ['step' => 'libs'])) ?>" id="insLibsForm" data-nu-once>
				<?= nu_csrf_field() ?>
				<div class="list-group mb-2">
				<?php foreach ($lv as $sl => $x): $best = $x['best'];
					$checked = isset($S['libs_set']) ? in_array($sl, (array)($S['libs'] ?? []), true) : ($best && $x['pack'] === ''); ?><?php // every available pack ticked by default (also the optional ones) ?>
					<label class="list-group-item d-flex gap-3 align-items-start nuInsLib" data-slot="<?= h($sl) ?>">
						<input class="form-check-input flex-shrink-0 mt-1" type="checkbox" name="slots[]" value="<?= h($sl) ?>"<?= $checked && $best ? ' checked' : '' ?><?= $best ? '' : ' disabled' ?>>
						<span class="flex-grow-1"><span class="fw-semibold"><?= h($x['title']) ?></span> <span class="small text-body-secondary">· <?= h(t('upd_libuse_' . $x['use'])) ?></span>
							<span class="d-block small"><?php if ($best): ?><?= h(t('ins_libs_from', $best['version'], $best['where'] === 'github' ? 'GitHub' : $best['folder'] . '/')) ?><?php else: ?><span class="text-body-secondary"><?= h(t('ins_libs_none')) ?></span><?php endif; ?>
							<?php if ($x['pack'] !== '' || $x['version'] !== ''): ?><span class="text-body-secondary"> · <?= h(t('ins_libs_now', $x['pack'] !== '' ? $x['pack'] : $x['version'])) ?></span><?php endif; ?></span>
							<?php foreach ($x['rejected'] as $c): ?><span class="d-block small text-danger"><i class="bi bi-shield-x me-1"></i><?= h(basename((string)($c['file'] ?? '')) . ': ' . implode(' ', $c['errors'])) ?></span><?php endforeach; ?>
							<?php if (!$x['rec']): ?><span class="d-block small text-body-secondary"><?= h(t('ins_libs_optional')) ?></span><?php endif; ?></span>
					</label>
				<?php endforeach; ?>
				</div>
				<p class="small text-body-secondary"><?= h(t('ins_libs_copy', '_install/', 'nunext-lib-<name>-<version>.zip')) ?></p>
				<div class="d-flex flex-wrap gap-2 mb-2">
					<button class="btn btn-sm btn-outline-secondary" type="submit" name="action" value="rescan" formnovalidate><i class="bi bi-arrow-repeat me-1"></i><?= h(t('ins_libs_rescan')) ?></button>
					<button class="btn btn-sm btn-outline-secondary" type="submit" name="action" value="gh" formnovalidate><i class="bi bi-github me-1"></i><?= h(t('lp_gh_check')) ?></button>
				</div>
				<div class="d-flex flex-wrap gap-2 mt-4">
					<button class="btn btn-outline-secondary" type="submit" name="action" value="back" formnovalidate><i class="bi bi-arrow-left"></i> <?= h(t('ins_back')) ?></button>
					<button class="btn btn-primary" type="submit" name="action" value="next" id="insNext"><?= h(t('ins_next')) ?> <i class="bi bi-arrow-right"></i></button>
				</div>
			</form>

		<?php elseif ($step === 'summary'): $d = $S['db']; $det = $S['detect'] ?? ['kind' => 'empty']; ?>
			<!-- ================================================================ summary / install -->
			<h1 class="h4"><?= h(t('ins_step_summary')) ?></h1>
			<?php if ($S['pending_config']): ?>
				<div class="alert alert-warning" id="insManual"><?= h(t('ins_manual_config', NuInstall::configPath())) ?></div>
				<textarea class="form-control font-monospace small mb-2" rows="10" readonly id="insConfigText"><?= h($S['pending_config']) ?></textarea>
				<div class="d-flex flex-wrap gap-2">
					<form method="post" action="<?= h(nu_url('install', ['step' => 'summary'])) ?>"><?= nu_csrf_field() ?><input type="hidden" name="action" value="download">
						<button class="btn btn-outline-primary" type="submit"><i class="bi bi-download me-1"></i><?= h(t('ins_download')) ?></button></form>
					<form method="post" action="<?= h(nu_url('install', ['step' => 'summary'])) ?>"><?= nu_csrf_field() ?><input type="hidden" name="action" value="recheck">
						<button class="btn btn-primary" type="submit" id="insRecheck"><i class="bi bi-arrow-repeat me-1"></i><?= h(t('ins_recheck')) ?></button></form>
				</div>
			<?php else: ?>
				<dl class="row small mb-3" id="insSummary">
					<dt class="col-sm-4"><?= h(t('ins_step_db')) ?></dt><dd class="col-sm-8"><?= h($d['type'] === 'sqlite' ? 'SQLite · ' . $d['name'] : ($d['type'] === 'sqlsrv' ? 'MSSQL' : 'MySQL') . ' · ' . $d['user'] . '@' . $d['host'] . ($d['port'] !== '' ? ':' . $d['port'] : '') . ' / ' . $d['name']) ?><?= $d['create'] ? ' · ' . h(t('ins_db_create_short')) : '' ?></dd>
					<dt class="col-sm-4"><?= h(t('ins_step_content')) ?></dt><dd class="col-sm-8"><?= h($det['kind'] === 'nubuilder' ? t('ins_sum_connect') : ($S['content']['choice'] === 'upload' ? t('ins_choice_upload') . ' · ' . ($S['content']['dump']['name'] ?? '') : t($S['content']['choice'] === 'nubuilder' ? 'ins_choice_nubuilder' : 'ins_choice_nunext'))) ?></dd>
					<dt class="col-sm-4"><?= h(t('ins_step_admin')) ?></dt><dd class="col-sm-8"><?= h($S['admin']['user']) ?><?= $S['admin']['email'] !== '' ? ' · ' . h($S['admin']['email']) : '' ?><?= $S['admin']['twofa'] ? ' · 2FA' : '' ?></dd>
					<dt class="col-sm-4"><?= h(t('ins_opt_url')) ?></dt><dd class="col-sm-8 text-break"><?= h($S['opt']['base_url']) ?></dd>
					<dt class="col-sm-4"><?= h(t('ins_opt_timezone')) ?></dt><dd class="col-sm-8"><?= h($S['opt']['timezone']) ?> · <?= (int)$S['opt']['timeout'] ?> min</dd>
					<dt class="col-sm-4">nuBuilder Forte</dt><dd class="col-sm-8 text-break"><?= h($S['opt']['nub_path'] ?: '–') ?><?= $S['opt']['shared'] ? ' · ' . h(t('ins_opt_shared_short')) : '' ?></dd>
					<dt class="col-sm-4"><?= h(t('ins_step_libs')) ?></dt><dd class="col-sm-8"
						id="insSumLibs"><?= h(($S['libs'] ?? []) ? implode(', ', array_map(static fn($x) => NuLibs::SLOTS[$x]['title'], $S['libs'])) : '–') ?></dd>
					<dt class="col-sm-4"><?= h(t('ins_config_file')) ?></dt><dd class="col-sm-8 text-break"><code><?= h(NuInstall::configPath()) ?></code></dd>
				</dl>
				<form method="post" action="<?= h(nu_url('install', ['step' => 'summary'])) ?>" class="d-flex flex-wrap gap-2" id="insInstallForm"<?=
					($S['content']['choice'] ?? '') === 'upload' && ($S['db']['type'] ?? '') !== 'sqlsrv' && !empty($S['content']['dump']['file'])
					? ' data-import-steps="1" data-import-text="' . h(t('ins_import_progress')) . '"' : '' ?>>
					<?= nu_csrf_field() ?>
					<button class="btn btn-outline-secondary" type="submit" name="action" value="back" formnovalidate><i class="bi bi-arrow-left"></i> <?= h(t('ins_back')) ?></button>
					<button class="btn btn-success" type="submit" name="action" value="install" id="insInstall"
						data-busy="<?= h(t('ins_installing')) ?>"><i class="bi bi-rocket-takeoff me-1"></i><?= h(t('ins_install')) ?></button>
				</form>
			<?php endif; ?>
		<?php endif; ?>
		</div>
	</div>
	<p class="text-center small text-body-secondary mt-3 mb-0"><?= h(t('ins_footer')) ?></p>
</main>
<script src="<?= nu_asset(NU_BS . '/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= nu_asset('assets/js/nubs.js') ?>"></script>
<script src="<?= nu_asset('assets/js/nuutil.js') ?>"></script>
<script src="<?= nu_asset('assets/js/nuapp.js') ?>"></script>
<?= nu_ts_foot() ?>
<script src="<?= nu_asset('assets/js/nuinstall.js') ?>"></script>
</body>
</html>
