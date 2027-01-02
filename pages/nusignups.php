<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/* Settings → Sign-in & security → Registration (core/nusignup.php): settings (globeadmin), requests, invitation links. */

NuAdmin::require('signup', 'view');
$u = NuAuth::user();
$isGa = !empty($u['globeadmin']) && empty($u['demo']);
$can = NuSignup::canDecide();
NuSchema::ensure();
$s = NuSignup::settings();
[$s, $errors] = NuSignupsPage::post($s, $isGa);

$tabs = ($isGa ? ['settings' => 'sh_title'] : []) + ['requests' => 'su_tab_requests', 'invites' => 'su_tab_invites'];
$tab = (string)($_GET['tab'] ?? '');
if (!isset($tabs[$tab])) $tab = (string)array_key_first($tabs);
$waiting = NuSignup::waiting();
$levels = NuSignup::levels();
$tip = static fn(string $k, mixed ...$a): string => nu_info_tip(t($k, ...$a), 'ms-1', true, '', 'signup-settings');
$err = static fn(string $k): string => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . h($errors[$k]) . '</div>' : '';
$opts = static function (string $sel, string $empty) use ($levels): string {
	$o = '<option value="">' . h($empty) . '</option>';
	foreach ($levels as $l) $o .= '<option value="' . h($l['id']) . '"' . ($sel === $l['id'] ? ' selected' : '') . '>' . h($l['code'] . ($l['name'] !== '' ? ' – ' . $l['name'] : '')) . '</option>';
	return $o;
};
$code = static fn(string $id): string => (string)(NuAcl::level($id)['sal_code'] ?? $id);
$when = static fn(?string $d): string => (string)$d === '' ? '' : date(nu_dfmt('d.m.Y H:i'), (int)strtotime((string)$d));
$link = $_SESSION[NuSess::SIGNUP_LINK] ?? '';
unset($_SESSION[NuSess::SIGNUP_LINK]);

NuSecurity::reauthForms(true);                          // Save asks for the password when it was entered too long ago (nuapp.js)
nu_layout_start(t('su_title'), 'home', ['container' => 'nuContainer', 'settings' => 'security', 'settings_page' => 'signups']);
echo nu_page_header(t('su_title'), ['icon' => 'bi-person-plus', 'sub' => t('su_hint'),
	'buttons' => $tab === 'settings' ? '<button class="btn nuBtnAct nuBtnSave" type="submit" form="suSet" data-nu-save><i class="bi bi-floppy me-1"></i>' . h(t('save')) . '</button>' : '']);
?>
<ul class="nav nav-tabs mb-3" id="suTabs">
	<?php foreach ($tabs as $k => $label): ?>
	<li class="nav-item"><a class="nav-link<?= $k === $tab ? ' active' : '' ?>"<?= $k === $tab ? ' aria-current="page"' : '' ?> href="<?= h(nu_url('signups', ['tab' => $k])) ?>"><?= h(t($label)) ?>
		<?php if ($k === 'requests' && $waiting): ?><span class="badge text-bg-warning" id="suWaitingN"><?= $waiting ?></span><?php endif; ?></a></li>
	<?php endforeach; ?>
</ul>
<?php if ($s['on'] && ($why = NuSignup::problem()) !== ''): ?>
	<div class="alert alert-warning d-flex gap-2" id="suProblem"><i class="bi bi-exclamation-triangle mt-1"></i><div><?= h($why) ?></div></div>
<?php endif; ?>

<?php if ($tab === 'settings'): // ------------------------------------------------------- settings ?>
<form method="post" action="<?= h(nu_url('signups', ['tab' => 'settings'])) ?>" id="suSet" data-nu-guard>
	<?= nu_csrf_field() ?><input type="hidden" name="action" value="save">
	<div class="card shadow-sm mb-3"><div class="card-body">
		<div class="form-check form-switch mb-3">
			<input class="form-check-input" type="checkbox" role="switch" id="suOn" name="on" value="1"<?= $s['on'] ? ' checked' : '' ?>>
			<label class="form-check-label fw-semibold" for="suOn"><?= h(t('su_on')) ?></label><?= $tip('su_on_tip') ?>
		</div>
		<fieldset id="suWho">
			<legend class="form-label fs-6"><?= h(t('su_who')) ?></legend>
			<?php foreach (NuSignup::WHO as $w): ?>
			<div class="form-check mb-1">
				<input class="form-check-input" type="radio" name="who" id="suWho_<?= $w ?>" value="<?= $w ?>"<?= $s['who'] === $w ? ' checked' : '' ?>>
				<label class="form-check-label" for="suWho_<?= $w ?>"><?= h(t('su_who_' . $w)) ?> <span class="small text-body-secondary">– <?= h(t('su_who_' . $w . '_d')) ?></span></label>
			</div>
			<?php endforeach; ?>
		</fieldset>
	</div></div>

	<div class="card shadow-sm mb-3" id="suLevels">
		<div class="card-header fw-semibold"><?= h(t('access_level')) ?><?= $tip('su_level_tip') ?></div>
		<div class="card-body">
			<div class="suDefault">
				<label class="form-label" for="suDefault"><?= h(t('su_default')) ?></label>
				<select class="form-select<?= isset($errors['default_access']) ? ' is-invalid' : '' ?>" id="suDefault" name="default_access"><?= $opts($s['default_access'], '–') ?></select>
				<?= $err('default_access') ?>
			</div>
			<div class="alert alert-info small py-2 mt-3 mb-0 d-flex gap-2"><i class="bi bi-info-circle mt-1"></i><div><?= h(t('su_data_note')) ?></div></div>
		</div>
		<div class="table-responsive border-top">
			<table class="table nu-table align-middle mb-0" id="suRules">
				<thead><tr><th><?= h(t('su_domain')) ?></th><th><?= h(t('access_level')) ?></th><th><span class="visually-hidden"><?= h(t('delete')) ?></span></th></tr></thead>
				<tbody>
				<?php foreach ([...$s['rules'], ['domain' => '', 'access' => '']] as $r): ?>
					<tr class="suRule">
						<td><input class="form-control form-control-sm" name="rule_domain[]" value="<?= h($r['domain']) ?>" placeholder="example.com" aria-label="<?= h(t('su_domain')) ?>" spellcheck="false" autocapitalize="off"></td>
						<td><select class="form-select form-select-sm" name="rule_access[]" aria-label="<?= h(t('access_level')) ?>"><?= $opts($r['access'], t('su_level_default')) ?></select></td>
						<td class="text-end"><button class="btn btn-sm btn-link text-danger suRuleDel" type="button" title="<?= h(t('delete')) ?>" aria-label="<?= h(t('delete')) ?>"><i class="bi bi-x-lg"></i></button></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<div class="card-body pt-2"><?= $err('rules') ?><button class="btn btn-sm nuBtnAct" type="button" id="suRuleAdd"><i class="bi bi-plus-lg me-1"></i><?= h(t('su_rule_add')) ?></button></div>
	</div>

	<div class="card shadow-sm mb-3" id="suAccounts">
		<div class="card-header fw-semibold"><?= h(t('su_accounts')) ?></div>
		<div class="card-body">
			<div class="form-check form-switch mb-3">
				<input class="form-check-input" type="checkbox" role="switch" id="suApproval" name="approval" value="1"<?= $s['approval'] ? ' checked' : '' ?>>
				<label class="form-check-label" for="suApproval"><?= h(t('su_approval')) ?></label><?= $tip('su_approval_tip') ?>
			</div>
			<div class="row g-3">
				<div class="col-md-6"><label class="form-label" for="suMailTo"><?= h(t('su_mail_to')) ?></label><?= $tip('su_mail_to_tip') ?>
					<input class="form-control" id="suMailTo" name="mail_to" value="<?= h($s['mail_to']) ?>" maxlength="500" spellcheck="false" autocapitalize="off"></div>
				<div class="col-md-6 col-xl-4"><label class="form-label" for="suExpire"><?= h(t('su_expire')) ?></label><?= $tip('su_expire_tip') ?>
					<input class="form-control" type="number" min="0" max="3650" id="suExpire" name="expire_days" value="<?= $s['expire_days'] ?>"></div>
			</div>
			<?php $all = NuSignup::fields(false); if ($all): ?>
			<div class="mt-3" id="suFieldsBox"><div class="form-label"><?= h(t('su_fields')) ?><?= $tip('su_fields_tip') ?></div>
				<div class="d-flex flex-wrap gap-3">
				<?php foreach ($all as $c => $f): ?>
					<div class="form-check"><input class="form-check-input" type="checkbox" id="suF_<?= h((string)$c) ?>" name="fields[]" value="<?= h((string)$c) ?>"<?= in_array((string)$c, $s['fields'], true) ? ' checked' : '' ?>>
						<label class="form-check-label" for="suF_<?= h((string)$c) ?>"><?= h(NuUserFields::label($f)) ?></label></div>
				<?php endforeach; ?>
				</div></div>
			<?php endif; ?>
		</div>
	</div>
</form>

<?php elseif ($tab === 'requests'): // ------------------------------------------------- requests ?>
<div class="card shadow-sm">
	<?php $rows = NuSignup::requests(); if (!$rows): ?>
		<?= nu_empty_state('bi-person-plus', t('su_none_requests')) ?>
	<?php else: ?>
	<div class="table-responsive"><table class="table nu-table align-middle mb-0" id="suReq" data-nu-phcards>
		<thead><tr><th><?= h(t('name')) ?></th><th><?= h(t('user_email')) ?></th><th><?= h(t('access_level')) ?></th><th><?= h(t('su_col_at')) ?></th><th><?= h(t('su_col_status')) ?></th><th><span class="visually-hidden"><?= h(t('edit')) ?></span></th></tr></thead>
		<tbody>
		<?php foreach ($rows as $r): $st = (string)$r['status'] === 'busy' ? 'waiting' : (string)$r['status']; $uf = (array)(json_decode((string)$r['data'], true)['uf'] ?? []); ?>
			<tr data-id="<?= h((string)$r['zzzzsys_nunext_signup_id']) ?>" data-status="<?= h($st) ?>">
				<td><?php if ((string)$r['user_id'] !== '' && NuAcl::can(NuAcl::FORM_USER)): ?><a href="<?= h(nu_url('user', ['id' => $r['user_id']])) ?>"><?= h((string)$r['name']) ?></a><?php else: ?><?= h((string)$r['name']) ?><?php endif; ?>
					<?php foreach (array_intersect_key($uf, NuUserFields::all()) as $c => $x): if ((string)$x === '') continue; $f = NuUserFields::all()[$c]; ?>
						<div class="small text-body-secondary"><?= h(NuUserFields::label($f)) ?>: <?= h(mb_strimwidth(NuUserFields::text($f, $x), 0, 120, '…')) ?></div><?php endforeach; ?></td>
				<td><?= h((string)$r['email']) ?></td><td><?= h($code((string)$r['access_id'])) ?></td><td class="text-nowrap"><?= h($when((string)$r['created_at'])) ?></td>
				<td><span class="badge <?= ['waiting' => 'text-bg-warning', 'done' => 'text-bg-success'][$st] ?? 'text-bg-secondary' ?>"><?= h(t('su_st_' . $st)) ?></span>
					<?php if ((string)$r['decided_by'] !== ''): ?><div class="small text-body-secondary"><?= h((string)$r['decided_by']) ?></div><?php endif; ?></td>
				<td><?php if ($st === 'waiting' && $can): ?><div class="d-flex gap-2">
					<?php foreach (['approve' => ['btn-success', 'bi-check-lg'], 'reject' => ['btn-outline-danger', 'bi-x-lg']] as $a => [$cls, $ic]): ?>
					<form method="post" action="<?= h(nu_url('signups', ['tab' => 'requests'])) ?>"<?= $a === 'reject' ? ' data-confirm="' . h(t('su_reject_confirm', (string)$r['email'])) . '" data-confirm-ok="' . h(t('su_reject')) . '" data-confirm-class="btn btn-danger"' : ' data-nu-once' ?>><?= nu_csrf_field() ?>
						<input type="hidden" name="action" value="<?= $a ?>"><input type="hidden" name="id" value="<?= h((string)$r['zzzzsys_nunext_signup_id']) ?>">
						<button class="btn btn-sm <?= $cls ?>" type="submit"><i class="bi <?= $ic ?> me-1"></i><?= h(t('su_' . $a)) ?></button></form>
					<?php endforeach; ?></div><?php endif; ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody></table></div>
	<?php endif; ?>
</div>

<?php else: // ------------------------------------------------------------------------ invitations ?>
<?php if ($link !== ''): ?>
	<div class="alert alert-success" id="suLinkBox"><div class="fw-semibold mb-2"><?= h(t('su_inv_link')) ?></div>
		<div class="input-group"><input class="form-control font-monospace" id="suLink" value="<?= h($link) ?>" readonly aria-label="<?= h(t('su_inv_link')) ?>">
			<button class="btn btn-outline-secondary" type="button" data-nu-copy="#suLink"><i class="bi bi-clipboard me-1"></i><?= h(t('copy')) ?></button></div></div>
<?php endif; ?>
<?php if (!$s['on']): ?><div class="alert alert-info py-2" id="suInvOff"><i class="bi bi-info-circle me-1"></i><?= h(t('su_inv_off')) ?></div><?php endif; ?>
<?php if ($can): ?>
<form method="post" action="<?= h(nu_url('signups', ['tab' => 'invites'])) ?>" class="card shadow-sm mb-3" id="suInvForm"><div class="card-body">
	<?= nu_csrf_field() ?><input type="hidden" name="action" value="invite">
	<div class="row g-3 align-items-end">
		<div class="col-md-4"><label class="form-label" for="suInvLabel"><?= h(t('su_inv_label')) ?></label><input class="form-control" id="suInvLabel" name="label" maxlength="100"></div>
		<div class="col-md-4"><label class="form-label" for="suInvAccess"><?= h(t('access_level')) ?></label><select class="form-select" id="suInvAccess" name="access" required><?= $opts('', '–') ?></select></div>
		<div class="col-6 col-md-2"><label class="form-label" for="suInvDays"><?= h(t('su_inv_days')) ?></label><input class="form-control" type="number" min="1" max="365" id="suInvDays" name="days" value="14" required></div>
		<div class="col-6 col-md-2"><label class="form-label" for="suInvUses"><?= h(t('su_inv_uses')) ?></label><input class="form-control" type="number" min="1" max="10000" id="suInvUses" name="uses" value="1" required></div>
		<div class="col-12"><button class="btn btn-primary" type="submit" id="suInvCreate"><i class="bi bi-link-45deg me-1"></i><?= h(t('su_inv_create')) ?></button>
			<span class="small text-body-secondary ms-2"><?= h(t('su_inv_note')) ?></span></div>
	</div></div>
</form>
<?php endif; ?>
<div class="card shadow-sm">
	<?php $rows = NuSignup::invitations(); if (!$rows): ?>
		<?= nu_empty_state('bi-link-45deg', t('su_none_invites')) ?>
	<?php else: ?>
	<div class="table-responsive"><table class="table nu-table align-middle mb-0" id="suInv" data-nu-phcards>
		<thead><tr><th><?= h(t('su_inv_label')) ?></th><th><?= h(t('access_level')) ?></th><th><?= h(t('su_inv_until')) ?></th><th><?= h(t('su_inv_used')) ?></th><th><span class="visually-hidden"><?= h(t('delete')) ?></span></th></tr></thead>
		<tbody>
		<?php foreach ($rows as $r): $open = strtotime((string)$r['expires_at']) > time() && (int)$r['uses'] < (int)$r['max_uses']; ?>
			<tr<?= $open ? '' : ' class="text-body-secondary"' ?>><td><?= h((string)$r['label'] !== '' ? (string)$r['label'] : '–') ?> <?php if (!$open): ?><span class="badge text-bg-secondary"><?= h(t('su_inv_ended')) ?></span><?php endif; ?></td>
				<td><?= h($code((string)$r['access_id'])) ?></td><td class="text-nowrap"><?= h($when((string)$r['expires_at'])) ?></td><td><?= (int)$r['uses'] ?> / <?= (int)$r['max_uses'] ?></td>
				<td class="text-end"><?php if ($can): ?><form method="post" action="<?= h(nu_url('signups', ['tab' => 'invites'])) ?>" data-confirm="<?= h(t('su_inv_delete_confirm')) ?>" data-confirm-ok="<?= h(t('delete')) ?>" data-confirm-class="btn btn-danger">
					<?= nu_csrf_field() ?><input type="hidden" name="action" value="invite_delete"><input type="hidden" name="id" value="<?= h((string)$r['zzzzsys_nunext_signup_invite_id']) ?>">
					<button class="btn btn-sm btn-link text-danger" type="submit" title="<?= h(t('delete')) ?>" aria-label="<?= h(t('delete')) ?>"><i class="bi bi-trash"></i></button></form><?php endif; ?></td></tr>
		<?php endforeach; ?>
		</tbody></table></div>
	<?php endif; ?>
</div>
<?php endif; ?>
<?php
nu_layout_end('<script src="' . nu_asset('assets/js/nusignups.js') . '"></script>');
