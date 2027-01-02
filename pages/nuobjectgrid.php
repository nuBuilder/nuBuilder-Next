<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * All objects as a table (?p=objectgrid&f=<form id>): every object of one form – tab, ID, type, label, order, position, size, align,
 * validation, access – in one editable table, as nuBuilder Forte's Form Objects grid. Changes are saved through the design API
 * (objects.batch, one undo step) under the rules of form drafts: an open draft is changed, a published form gets a draft first.
 * The table itself is drawn by assets/js/nuobjectgrid.js from the API's state.
 */

$formId = trim((string)($_GET['f'] ?? ''));
$meta = $formId !== '' ? NuFormMeta::load($formId, true) : null;
if (!$meta || ($meta->isSystem() && !$meta->isUserHome()) || $meta->type() === 'page') { http_response_code(404); nu_fatal(t('record_not_found'), '', true); }
if (!NuAcl::can(NuAcl::FORM_FORM, 'view')) { http_response_code(403); nu_fatal(t('err_forbidden'), '', true); }

$edit  = NuDesign::allowed($meta);
$title = trim((string)$meta->form['sfo_description']) !== '' ? (string)$meta->form['sfo_description'] : (string)$meta->form['sfo_code'];
$forte = nu_form_exists('nuobjectgrid') && NuAcl::can('nuobjectgrid') ? nu_url('form', ['f' => 'nuobjectgrid', 'r' => $meta->id]) : '';
$keys = ['og_title', 'og_search', 'og_all_tabs', 'og_all_types', 'og_changed_only', 'og_save', 'og_saved', 'og_none', 'og_shown',
	'og_sel_n', 'og_select', 'og_bulk_field', 'og_bulk_value', 'og_bulk_apply', 'og_bulk_clear', 'og_properties', 'og_draft', 'og_draft_new', 'og_live', 'og_publish',
	'og_discard', 'og_discard_ask', 'og_published', 'og_discarded', 'og_leave', 'og_readonly', 'og_no_tab', 'og_err_load', 'og_err_number', 'og_err_many', 'og_sel_hidden',
	'builder_obj_tab', 'builder_obj_id', 'builder_obj_type', 'builder_obj_label', 'ds_order', 'builder_top', 'builder_left', 'builder_width',
	'builder_height', 'builder_obj_align', 'builder_obj_validate', 'builder_obj_access', 'builder_obj_cloneable', 'ds_align_left', 'ds_align_center',
	'ds_align_right', 'yes', 'no', 'cancel'];
$texts = [];
foreach ($keys as $k) $texts[$k] = t($k);
foreach ([0, 1, 2, 3] as $i) $texts['bf_validate_' . $i] = t('bf_validate_' . $i);
foreach ([0, 1, 2, 3, 4, 9] as $i) $texts['bf_access_' . $i] = t('bf_access_' . $i);
foreach (['input', 'select', 'textarea', 'editor', 'display', 'calc', 'lookup', 'subform', 'html', 'chart', 'word', 'contentbox', 'run', 'image'] as $ty) $texts['bf_type_' . $ty] = t('bf_type_' . $ty);
$data = [
	'max' => NuBuilderApi::BATCH_MAX, 'form_id' => $meta->id, 'edit' => $edit, 'draft' => $edit ? NuFormDraft::info(NuFormDraft::openFor($meta->id)) : null,
	'unpublished' => (string)($meta->form['sfo_status'] ?? '') === '0', 'can_publish' => NuFormDraft::canPublish(),
	'design' => nu_url('form', ['f' => $meta->id, 'design' => '1']), 'texts' => $texts,
];

nu_body_class('nuObjGridPage');
nu_layout_start(t('og_title') . ' – ' . $title, 'forms');
echo nu_page_header(t('og_title'), [
	'icon' => 'bi-table', 'sub' => $title . ' (' . (string)$meta->form['sfo_code'] . ')', 'tip' => t('og_tip'),
	'crumbs' => [[t('nav_forms'), nu_url('forms')], [$title, nu_url('form', ['f' => $meta->id])]],
	'buttons' => ($edit ? '<button type="button" class="btn nuBtnAct nuBtnSave" id="ogSave" data-nu-save disabled><i class="bi bi-floppy"></i> ' . h(t('og_save'))
		. ' <span class="badge text-bg-secondary ms-1" id="ogCount">0</span></button>' : '')
		. '<a class="btn nuBtnAct" id="ogDesign" href="' . h($data['design']) . '" target="_blank" rel="noopener"><i class="bi bi-pencil-square"></i> ' . h(t('og_design')) . '</a>'
		. ($forte !== '' ? '<a class="btn nuBtnAct" id="ogForte" href="' . h($forte) . '" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> ' . h(t('og_forte')) . '</a>' : ''),
]);
?>
<div id="ogApp" data-og="<?= h((string)json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) ?>">
	<div class="alert alert-info py-2 d-flex flex-wrap align-items-center gap-2" id="ogDraftBar" hidden>
		<i class="bi bi-pencil" aria-hidden="true"></i><span id="ogDraftText" class="me-auto"></span>
		<button type="button" class="btn btn-sm btn-primary" id="ogPublish" hidden></button>
		<button type="button" class="btn btn-sm btn-outline-danger" id="ogDiscard" hidden></button>
	</div>
	<div class="card nuListCard">
		<div class="nuListFilter d-flex flex-wrap align-items-center gap-2 p-2">
			<input type="search" class="form-control" id="ogSearch" aria-label="<?= h(t('og_search')) ?>" placeholder="<?= h(t('og_search')) ?>">
			<select class="form-select" id="ogTab" aria-label="<?= h(t('builder_obj_tab')) ?>"></select>
			<select class="form-select" id="ogType" aria-label="<?= h(t('builder_obj_type')) ?>"></select>
			<div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" id="ogChanged">
				<label class="form-check-label" for="ogChanged"><?= h(t('og_changed_only')) ?></label></div>
			<span class="text-body-secondary small ms-auto" id="ogShown"></span>
		</div>
		<div class="ogBulk d-flex flex-wrap align-items-center gap-2 px-2 pb-2" id="ogBulk" hidden>
			<span class="fw-semibold" id="ogSelN"></span>
			<select class="form-select form-select-sm" id="ogBulkField" aria-label="<?= h(t('og_bulk_field')) ?>"></select>
			<span id="ogBulkValueBox"></span>
			<button type="button" class="btn btn-sm btn-primary" id="ogBulkApply"><?= h(t('og_bulk_apply')) ?></button>
			<button type="button" class="btn btn-sm btn-outline-secondary" id="ogBulkClear"><?= h(t('og_bulk_clear')) ?></button>
		</div>
		<div class="table-responsive">
			<table class="table nu-table align-middle mb-0 ogTable" id="ogTable"><thead></thead><tbody></tbody></table>
		</div>
	</div>
	<div class="text-body-secondary small mt-2" id="ogMsg" role="status"></div>
</div>
<?php
nu_layout_end('<script src="' . nu_asset('assets/js/nuobjectgrid.js') . '"></script>');
