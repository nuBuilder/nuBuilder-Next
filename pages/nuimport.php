<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * CSV import (globeadmin) – wizard in assets/js/nuimport.js, logic in core/nuimport.php.
 * POST (CSRF-checked in index.php), JSON answers: action = upload | preview | columns | sample | check | import | sheet | encoding | discard
 */

// admin rights: the globeadmin, or a user whose admin role has the right (core/nuadmin.php);
// users: also whoever may add users – then only the target "Users" (NuImport::targets)
// permission items of type "Data import": their tables only (NuImport::allowedTables / modesFor)
if (!NuImport::canUsers() && !NuImport::itemRules()) NuAdmin::require('import', 'change');

// template of the user import: the column titles as CSV – fill in with Excel, save as CSV, upload in step 1
if (!nu_is_post() && ($_GET['action'] ?? '') === 'template' && ($_GET['target'] ?? '') === 'users') {
	if (!NuImport::canUsers()) NuAcl::require(NuAcl::FORM_USER, 'add');
	header('Cache-Control: no-store');
	if (($zip = NuImport::userTemplateZip()) !== null) {            // CSV + readme.txt
		header('Content-Type: application/zip');
		header('Content-Disposition: attachment; filename="users-import-template.zip"');
		header('Content-Length: ' . strlen($zip));
		exit($zip);
	}
	header('Content-Type: text/csv; charset=utf-8');
	header('Content-Disposition: attachment; filename="users-import-template.csv"');
	exit(NuImport::userTemplate());
}
if (NuImpersonate::active()) { nu_flash('warning', t('imp_err_route')); nu_redirect(nu_url('home')); }

NuImportPage::post(get_defined_vars());   // the POST actions (code review R7, nuimportpage.php)

// ------------------------------------------------------------------ page
$texts = [];
foreach (['imp_col_n', 'imp_none', 'imp_const', 'imp_nuid', 'imp_detected', 'imp_auto_mapped', 'imp_nothing_mapped', 'imp_cleared', 'imp_rows_found', 'imp_required',
	'imp_pk', 'imp_auto', 'imp_default', 'imp_sum_insert', 'imp_sum_update', 'imp_sum_unchanged', 'imp_sum_failed', 'imp_check_ok', 'imp_check_errors', 'imp_done',
	'imp_rolled_back', 'imp_config_loaded', 'imp_config_bad', 'imp_config_applied', 'imp_more_errors', 'imp_line', 'imp_column', 'imp_value', 'imp_message',
	'imp_fmt_auto', 'imp_fmt_timestamp', 'imp_fmt_excel', 'imp_working', 'imp_err_network', 'imp_choose_table', 'imp_key_needed', 'imp_bytes',
	'imp_same_as', 'imp_confirm', 'imp_dup_ask', 'imp_profile_hint', 'imp_u_target', 'imp_sum_skipped', 'imp_u_skipped', 'imp_u_welcome_n', 'imp_u_random_n', 'imp_u_done', 'imp_u_choose_level'] as $k) $texts[$k] = t($k);
$canTables = NuImport::canTables();
$target = ($_GET['target'] ?? '') === 'users' && NuImport::canUsers() ? NuImport::USERS : '';
$formats = NuImport::dateFormats();
nu_layout_start(t('imp_title'), 'home', ['head' => '<link rel="stylesheet" href="' . nu_asset(NU_TOMSELECT . '/tom-select.bootstrap5.min.css') . '">']);
?>
<nav aria-label="breadcrumb">
	<ol class="breadcrumb small mb-2">
		<li class="breadcrumb-item"><a href="<?= h(nu_url('home')) ?>"><?= h(t('nav_home')) ?></a></li>
		<?php if ($target !== ''): ?><li class="breadcrumb-item"><a href="<?= h(nu_url('users')) ?>"><?= h(t('nav_users')) ?></a></li><?php endif; ?>
		<li class="breadcrumb-item active" aria-current="page"><?= h(t('imp_title')) ?></li>
	</ol>
</nav>
<div id="impApp" data-texts="<?= h(json_encode($texts, JSON_UNESCAPED_UNICODE)) ?>" data-formats="<?= h(json_encode($formats, JSON_UNESCAPED_UNICODE)) ?>"
	 data-tables="<?= h(json_encode($canTables ? NuImport::allowedTables() : [], JSON_UNESCAPED_UNICODE)) ?>" data-users="<?= NuImport::canUsers() ? '1' : '0' ?>"
	 data-modes="<?= h(json_encode(NuImport::allTables() ? (object)[] : array_map(static fn($r) => NuImport::modesFor($r), array_combine(array_keys(NuImport::itemRules()), array_keys(NuImport::itemRules())) ?: []), JSON_UNESCAPED_UNICODE)) ?>"
	 data-target="<?= h($target) ?>" data-max-mb="<?= NuImport::maxBytes() >> 20 ?>" data-lang="<?= h(nu_lang()) ?>">
	<?= nu_csrf_field() ?>
	<div class="nuTitleBar mb-3">
		<h1 class="h4 mb-0"><i class="bi bi-file-earmark-arrow-up me-2"></i><?= h(t('imp_title')) ?></h1>
		<div class="d-flex flex-wrap gap-2 align-items-center"><?= nu_back_button() ?>
		<ol class="impSteps list-unstyled d-flex gap-2 mb-0 small ms-auto" aria-label="<?= h(t('imp_steps')) ?>">
			<li data-step="1" class="active"><span>1</span><?= h(t('imp_step_file')) ?></li>
			<li data-step="2"><span>2</span><?= h(t('imp_step_map')) ?></li>
			<li data-step="3"><span>3</span><?= h(t('imp_step_check')) ?></li>
		</ol></div>
	</div>
	<div id="impMsg" aria-live="polite"></div>
	<?php if (!NuImport::allTables() && ($rules = NuImport::itemRules())): // permission items of type Data import: where the right comes from ?>
		<div class="alert alert-info small d-flex gap-2" id="impItemsNote"><i class="bi bi-key mt-1"
			aria-hidden="true"></i><div><?= h(t('imp_items_note', implode(', ', array_keys($rules)), implode(', ', array_unique(array_merge(...array_column($rules, 'items')))))) ?></div></div>
	<?php endif; ?>

	<!-- step 1: file -->
	<section class="impStep" data-step="1">
		<div class="card shadow-sm mb-3"><div class="card-body">
			<label class="impDrop" id="impDrop" for="impFile">
				<i class="bi bi-cloud-arrow-up fs-2 d-block mb-1"></i>
				<?php $pssOk = NuSpreadsheet::available(); ?>
				<span class="fw-semibold"><?= h(t($pssOk ? 'imp_drop_xlsx' : 'imp_drop')) ?></span>
				<span class="small text-body-secondary d-block"><?= h($pssOk ? t('imp_drop_hint_xlsx2', NuImport::maxBytes() >> 20) : t('imp_drop_hint', NuImport::maxBytes() >> 20)) ?></span>
				<input type="file" id="impFile" accept=".csv,.txt,.tsv,.tab,text/csv,text/plain<?= $pssOk ? ',.xlsx,.xls,.ods' : '' ?>" class="visually-hidden">
			</label>
			<?php if (!$pssOk): // Excel files need the PhpSpreadsheet library pack ?>
				<div class="small text-body-secondary mt-2" id="impXlsxHint"><i class="bi bi-file-earmark-spreadsheet me-1" aria-hidden="true"></i><?= h(NuSpreadsheet::problem() ?: t('pss_missing')) ?>
					<?php if (NuAdmin::can('update')): ?> <a href="<?= h(nu_url('update', ['tab' => 'libraries'])) ?>#libraries"><?= h(t('pss_install_link')) ?></a><?php endif; ?></div>
			<?php endif; ?>
			<div class="d-flex flex-wrap gap-2 align-items-center mt-2">
				<label class="btn btn-sm btn-outline-secondary mb-0" for="impConfigFile"><i class="bi bi-folder2-open me-1"></i><?= h(t('imp_config_load')) ?></label>
				<input type="file" id="impConfigFile" accept=".json,application/json" class="visually-hidden">
				<?php $tpls = NuImport::canUsers() ? [['users', t('imp_tpl_users'), t('imp_tpl_zip_tip')]] : [];   // templates: always offered; a new one = an entry here + its action=template branch above ?>
				<?php if ($tpls): ?>
					<div class="dropdown" id="impTplMenu">
						<button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="impTplBtn" data-bs-toggle="dropdown"
							aria-expanded="false"><i class="bi bi-file-earmark-arrow-down me-1"></i><?= h(t('imp_tpl_menu')) ?></button>
						<ul class="dropdown-menu impTplList" aria-labelledby="impTplBtn">
							<?php foreach ($tpls as [$key, $label, $tip]): ?>
								<li><a class="dropdown-item" href="<?= h(nu_url('import', ['target' => $key, 'action' => 'template'])) ?>" download
									data-tpl="<?= h($key) ?>"><span class="d-block"><?= h($label) ?></span><span class="d-block small text-body-secondary text-wrap"><?= h($tip) ?></span></a></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
				<span class="small text-body-secondary" id="impConfigInfo"><?= h(t('imp_config_hint')) ?></span>
			</div>
		</div></div>
		<div class="card shadow-sm d-none" id="impFileCard">
			<div class="card-header d-flex flex-wrap gap-2 align-items-center">
				<span class="fw-semibold me-auto" id="impFileInfo"></span>
				<span class="small text-body-secondary" id="impRowCount"></span>
			</div>
			<div class="card-body">
				<div class="row g-2 mb-3">
					<div class="col-sm-6 col-lg-6 d-none" id="impSheetWrap"><!-- spreadsheets: the sheet instead of separator and quote -->
						<label class="form-label small mb-1" for="impSheet"><?= h(t('imp_sheet')) ?></label>
						<select class="form-select" id="impSheet"></select>
					</div>
					<div class="col-sm-6 col-lg-3 impCsvOnly">
						<label class="form-label small mb-1" for="impDelimiter"><?= h(t('imp_delimiter')) ?></label>
						<div class="input-group">
							<select class="form-select" id="impDelimiter">
								<?php foreach (['semicolon' => ';', 'comma' => ',', 'tab' => 'tab', 'pipe' => '|', 'custom' => 'custom'] as $k => $v): ?>
									<option value="<?= h($v) ?>"><?= h(t('imp_delim_' . $k)) ?></option>
								<?php endforeach; ?>
							</select>
							<input type="text" class="form-control text-center impCustomDelim d-none" id="impDelimiterCustom" maxlength="1" aria-label="<?= h(t('imp_delim_custom')) ?>">
						</div>
					</div>
					<div class="col-sm-6 col-lg-3 impCsvOnly">
						<label class="form-label small mb-1" for="impQuote"><?= h(t('imp_quote')) ?></label>
						<select class="form-select" id="impQuote"><option value='"'>" (<?= h(t('imp_quote_double')) ?>)</option><option value="'">' (<?= h(t('imp_quote_single')) ?>)</option></select>
					</div>
					<div class="col-sm-6 col-lg-3 impCsvOnly">
						<label class="form-label small mb-1" for="impEncoding"><?= h(t('imp_encoding')) ?></label><?= nu_info_tip(t('imp_encoding_tip'), 'ms-1', true, '', 'csv-import') ?>
						<select class="form-select" id="impEncoding"><option value=""><?= h(t('imp_encoding_auto')) ?></option>
							<?php foreach (NuImport::ENCODINGS as $k => $v): ?><option value="<?= h($k) ?>"><?= h($v) ?></option><?php endforeach; ?></select>
					</div>
					<div class="col-sm-6 col-lg-3 d-flex align-items-end">
						<div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" id="impHeader" checked>
							<label class="form-check-label" for="impHeader"><?= h(t('imp_header')) ?></label></div>
					</div>
				</div>
				<div class="table-responsive impPreview"><table class="table table-sm table-bordered mb-0" id="impPreview"></table></div>
				<div class="small text-body-secondary mt-1"><?= h(t('imp_preview_hint')) ?></div>
				<div class="alert alert-warning small py-2 mt-2 mb-0 d-none" id="impNotes" role="status"></div>
			</div>
			<div class="card-footer d-flex gap-2 justify-content-end">
				<button class="btn btn-outline-secondary" type="button" data-imp="restart"><?= h(t('imp_other_file')) ?></button>
				<button class="btn btn-primary" type="button" data-imp="to2"><?= h(t('imp_next')) ?> <i class="bi bi-arrow-right ms-1"></i></button>
			</div>
		</div>
	</section>

	<!-- step 2: table and mapping -->
	<section class="impStep d-none" data-step="2">
		<div class="card shadow-sm mb-3"><div class="card-body">
			<div class="row g-3 align-items-end">
				<div class="col-md-6 col-lg-4">
					<label class="form-label" for="impTable"><?= h(t('imp_table')) ?> <span class="text-danger">*</span></label>
					<select id="impTable" placeholder="<?= h(t('imp_choose_table')) ?>"></select>
				</div>
				<div class="col-md-6 col-lg-8 d-flex flex-wrap gap-2">
					<button class="btn btn-outline-primary" type="button" data-imp="automap"><i class="bi bi-magic me-1"></i><?= h(t('imp_automap')) ?></button>
					<button class="btn btn-outline-secondary" type="button" data-imp="clear"><i class="bi bi-eraser me-1"></i><?= h(t('imp_clear')) ?></button>
				</div>
			</div>
		</div></div>
		<div class="card shadow-sm mb-3 d-none" id="impMapCard">
			<div class="table-responsive">
				<table class="table align-middle mb-0 nu-table impMap">
					<thead><tr><th><?= h(t('imp_db_column')) ?></th><th><?= h(t('imp_source')) ?></th><th><?= h(t('dxp_format')) ?></th><th><?= h(t('imp_preview')) ?></th></tr></thead>
					<tbody id="impMapBody"></tbody>
				</table>
			</div>
		</div>
		<div class="card shadow-sm mb-3 d-none" id="impOptCard">
			<div class="card-header fw-semibold"><i class="bi bi-sliders me-2"></i><?= h(t('imp_options')) ?></div>
			<div class="card-body">
				<div class="form-check form-switch mb-3 d-none" id="impProfileWrap"><input class="form-check-input" type="checkbox" role="switch" id="impProfile">
					<label class="form-check-label" for="impProfile"><?= h(t('imp_profile')) ?></label> <?= nu_info_tip(t('imp_profile_tip'), 'ms-1', true, '', 'csv-import') ?></div>
				<div class="row g-3">
					<div class="col-md-6 col-lg-4 impTableOnly">
						<label class="form-label small mb-1" for="impMode"><?= h(t('imp_mode')) ?></label>
						<select class="form-select" id="impMode">
							<option value="insert"><?= h(t('imp_mode_insert')) ?></option>
							<option value="update"><?= h(t('imp_mode_update')) ?></option>
							<option value="upsert"><?= h(t('imp_mode_upsert')) ?></option>
						</select>
					</div>
					<div class="col-md-6 col-lg-4 d-none" id="impKeyGroup">
						<label class="form-label small mb-1" for="impKey"><?= h(t('imp_key')) ?></label>
						<?= nu_info_tip(t('imp_key_tip'), 'ms-1', true, '', 'csv-import') ?>
						<select class="form-select" id="impKey" multiple></select>
					</div>
					<div class="col-md-6 col-lg-4">
						<label class="form-label small mb-1" for="impDecimal"><?= h(t('imp_decimal')) ?></label>
						<select class="form-select" id="impDecimal"><option value=".">1,234.50 / 1'234.50</option><option value=",">1.234,50</option></select>
					</div>
					<div class="col-md-6 col-lg-4">
						<label class="form-label small mb-1" for="impEmpty"><?= h(t('imp_empty')) ?></label>
						<select class="form-select" id="impEmpty"><option value="null"><?= h(t('imp_empty_null')) ?></option><option value="keep"><?= h(t('imp_empty_keep')) ?></option><option value="leave"><?= h(t('imp_empty_leave')) ?></option></select>
					</div>
					<div class="col-md-6 col-lg-4 impTableOnly">
						<label class="form-label small mb-1" for="impNulltext"><?= h(t('imp_nulltext')) ?></label><?= nu_info_tip(t('imp_nulltext_tip'), 'ms-1', true, '', 'csv-import') ?>
						<input type="text" class="form-control" id="impNulltext" maxlength="20" placeholder="NULL" autocomplete="off">
					</div>
					<div class="col-md-6 col-lg-4">
						<label class="form-label small mb-1" for="impOnError"><?= h(t('imp_on_error')) ?></label>
						<select class="form-select" id="impOnError"><option value="stop"><?= h(t('imp_on_error_stop')) ?></option><option value="skip"><?= h(t('imp_on_error_skip')) ?></option></select>
					</div>
					<div class="col-md-6 col-lg-4 d-flex flex-column justify-content-end gap-1">
						<div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="impTrim"
							checked><label class="form-check-label" for="impTrim"><?= h(t('imp_trim')) ?></label></div>
						<div class="form-check form-switch impTableOnly"><input class="form-check-input" type="checkbox" role="switch" id="impAudit"
							checked><label class="form-check-label" for="impAudit"><?= h(t('imp_audit')) ?></label></div>
					</div>
					<div class="col-12 impUsersOnly d-none">
						<?php $mailOk = NuMail::configured(); ?>
						<div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" role="switch" id="impWelcome"<?= $mailOk ? ' checked' : ' disabled' ?>>
							<label class="form-check-label" for="impWelcome"><?= h(t('imp_u_welcome')) ?></label>
							<?php $tipText = ($mailOk ? '' : t('welcome_err_mail') . ' ') . t('imp_u_welcome_hint', NuPwPolicy::minLength(), NuWelcome::hours()); ?>
							<?= nu_info_tip($tipText) ?></div>
					</div>
				</div>
			</div>
		</div>
		<div class="d-flex flex-wrap gap-2 justify-content-end">
			<button class="btn btn-outline-secondary me-auto" type="button" data-imp="to1"><i class="bi bi-arrow-left me-1"></i><?= h(t('back')) ?></button>
			<button class="btn btn-outline-secondary" type="button" data-imp="saveconfig"><i class="bi bi-download me-1"></i><?= h(t('imp_config_save')) ?></button>
			<button class="btn btn-primary" type="button" data-imp="check"><i class="bi bi-clipboard-check me-1"></i><?= h(t('imp_check')) ?></button>
		</div>
	</section>

	<!-- step 3: check and import -->
	<section class="impStep d-none" data-step="3">
		<div class="row g-3 mb-3" id="impSummary"></div>
		<div class="alert d-none" id="impResult"></div>
		<div class="alert alert-info d-none" id="impSkipped"></div>
		<div class="card shadow-sm mb-3 d-none" id="impErrCard">
			<div class="card-header d-flex align-items-center gap-2"><span class="fw-semibold me-auto"><i class="bi bi-exclamation-triangle me-2 text-danger"></i><?= h(t('imp_errors')) ?></span>
				<button class="btn btn-sm btn-outline-secondary" type="button" data-imp="errcsv"><i class="bi bi-download me-1"></i><?= h(t('imp_errors_csv')) ?></button></div>
			<div class="table-responsive impErrors"><table class="table table-sm mb-0 nu-table"><thead><tr><th><?= h(t('imp_line')) ?></th><th><?= h(t('imp_column')) ?></th><th><?= h(t('imp_value')) ?></th><th><?= h(t('imp_message')) ?></th></tr></thead><tbody id="impErrBody"></tbody></table></div>
		</div>
		<div class="d-flex flex-wrap gap-2 justify-content-end">
			<button class="btn btn-outline-secondary me-auto" type="button" data-imp="to2"><i class="bi bi-arrow-left me-1"></i><?= h(t('imp_back_map')) ?></button>
			<button class="btn btn-outline-secondary d-none" type="button" data-imp="saveconfig" id="impSaveAfter"><i class="bi bi-download me-1"></i><?= h(t('imp_config_save')) ?></button>
			<button class="btn btn-outline-secondary d-none" type="button" data-imp="restart" id="impNew"><i class="bi bi-plus-lg me-1"></i><?= h(t('imp_new')) ?></button>
			<button class="btn btn-success" type="button" data-imp="import" id="impGo"><i class="bi bi-database-add me-1"></i><?= h(t('imp_import')) ?></button>
		</div>
	</section>
</div>
<?php
nu_layout_end('<script src="' . nu_asset(NU_TOMSELECT . '/tom-select.complete.min.js') . '"></script><script src="' . nu_asset('assets/js/nuimport.js') . '"></script>');
