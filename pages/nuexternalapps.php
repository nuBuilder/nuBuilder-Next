<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * Settings → Sign-in & security → External PHP programs (the globeadmin): folders / files of programs written for nuBuilder Forte that get
 * the sign-in of nuBuilder Next's users in Forte's format (core/nuexternalapps.php NuExternalApps). POST action=save | end.
 */

$u = NuAuth::user();
if (!$u || empty($u['globeadmin']) || !empty($u['demo'])) {
	http_response_code(403);
	nu_fatal(t('err_forbidden'), t('err_forbidden_hint'), true);
}

$s = NuExternalApps::settings();
$errors = [];
$form = null;              // posted values shown again after an error
['errors' => $errors, 's' => $s, 'form' => $form] = NuExternalappsPage::post(get_defined_vars());

$tip = static fn(string $text): string => nu_info_tip($text, 'ms-1', true, '', 'pages-external-session');
$err = static fn(string $k): string => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . h($errors[$k]) . '</div>' : '';
$inv = static fn(string $k): string => isset($errors[$k]) ? ' is-invalid' : '';
$on = $form ? !empty($form['on']) : $s['on'];
$paths = $form ? (string)($form['paths'] ?? '') : implode("\n", $s['paths']);
$name = $form ? (string)($form['name'] ?? '') : $s['name'];
$hours = $form ? (int)($form['hours'] ?? 0) : $s['hours'];
$count = NuExternalApps::count();

NuSecurity::reauthForms(true);                          // Save asks for the password when it was entered too long ago (nuapp.js)
nu_layout_start(t('xapp_title'), 'home', ['container' => 'nuContainer', 'settings' => 'security', 'settings_page' => 'externalapps']);
?>
<?= nu_page_header(t('xapp_title'), ['icon' => 'bi-box-arrow-in-right', 'sub' => t('xapp_hint'), 'buttons' => '<button class="btn nuBtnAct nuBtnSave" type="submit" form="xaForm" data-nu-save>'
	. '<i class="bi bi-floppy me-1"></i>' . h(t('save')) . '</button>']) ?>

<form method="post" action="<?= h(nu_url('externalapps')) ?>" id="xaForm" data-nu-guard>
	<?= nu_csrf_field() ?><input type="hidden" name="action" value="save">
	<div class="card shadow-sm mb-3">
		<div class="card-body">
			<div class="form-check form-switch mb-3">
				<input class="form-check-input" type="checkbox" role="switch" id="xaOn" name="on" value="1"<?= $on ? ' checked' : '' ?>>
				<label class="form-check-label fw-semibold" for="xaOn"><?= h(t('xapp_on')) ?></label><?= $tip(t('xapp_on_tip')) ?>
			</div>
			<div class="mb-3">
				<label class="form-label" for="xaPaths"><?= h(t('xapp_paths')) ?></label><?= $tip(t('xapp_paths_tip')) ?>
				<textarea class="form-control font-monospace<?= $inv('paths') ?>" id="xaPaths" name="paths" rows="4" spellcheck="false" placeholder="/tools/myapp/&#10;/myapp.php"><?= h($paths) ?></textarea>
				<?= $err('paths') ?>
				<?php if (!$form): foreach ($s['paths'] as $p): if (NuExternalApps::found($p) === false): ?>
					<div class="small text-warning-emphasis mt-1 xaMissing"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i><?= h(t('xapp_missing', $p)) ?></div>
				<?php endif; endforeach; endif; ?>
			</div>
			<div class="row g-3">
				<div class="col-sm-6">
					<label class="form-label" for="xaName"><?= h(t('xapp_name')) ?></label><?= $tip(t('xapp_name_tip')) ?>
					<input class="form-control font-monospace<?= $inv('name') ?>" id="xaName" name="name" value="<?= h($name) ?>" maxlength="64" spellcheck="false" autocomplete="off">
					<?= $err('name') ?>
				</div>
				<div class="col-sm-6">
					<label class="form-label" for="xaHours"><?= h(t('xapp_hours')) ?></label><?= $tip(t('xapp_hours_tip')) ?>
					<input class="form-control" type="number" id="xaHours" name="hours" value="<?= $hours ?>" min="0" max="<?= NuExternalApps::MAX_HOURS ?>">
				</div>
			</div>
		</div>
	</div>
</form>

<?php if ($count): ?>
<form method="post" action="<?= h(nu_url('externalapps')) ?>" class="mb-4 d-flex flex-wrap gap-2 align-items-center" id="xaEndForm"
	data-confirm="<?= h(t('xapp_end_ask')) ?>" data-confirm-ok="<?= h(t('xapp_end')) ?>" data-confirm-class="btn btn-danger">
	<?= nu_csrf_field() ?><input type="hidden" name="action" value="end">
	<button class="btn nuBtnAct" type="submit" id="xaEnd"><i class="bi bi-box-arrow-right me-1"></i><?= h(t('xapp_end')) ?></button>
	<span class="small text-body-secondary" id="xaCount"><?= h(t('xapp_count', $count)) ?></span>
</form>
<?php endif;
nu_layout_end();
