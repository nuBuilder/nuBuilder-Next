<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * Registration (core/nusignup.php) for visitors:
 *   ?p=signup             the form (?i=<invitation> = with an invitation link)
 *   ?p=signup&r=…&t=…     the link of the e-mail: choose the password, the account is created (or waits for approval)
 */

if (NuAuth::user()) nu_redirect(nu_url('home'));
$back = '<a class="btn btn-outline-secondary w-100" href="' . h(nu_url('login')) . '">' . h(t('back_to_login')) . '</a>';
$note = static function (string $type, string $icon, string $text, string $id) use ($back): never {
	nu_center_start(t('su_link'), '', 'bi-person-plus');
	echo '<div class="alert alert-' . $type . ' d-flex gap-2" role="status" id="' . $id . '"><i class="bi ' . $icon . ' mt-1"></i><div>' . h($text) . '</div></div>' . $back;
	nu_center_end();
	exit;
};
if (!NuSignup::ready()) $note('warning', 'bi-exclamation-triangle', t('su_closed'), 'suClosed');

// ------------------------------------------------------------------ the link of the e-mail
if (isset($_GET['r'])) {
	$rid = (string)$_GET['r'];
	$tok = is_string($_GET['t'] ?? null) ? $_GET['t'] : '';
	$r = NuSignup::open($rid, $tok);
	if (!$r) $note('warning', 'bi-exclamation-triangle', t('su_link_bad'), 'suBad');
	[$errors, $res] = NuSignupPage::password($r);
	if ($res && $res['state'] === 'waiting') $note('success', 'bi-hourglass-split', t('su_done_wait'), 'suWaiting');
	if ($res) {
		nu_flash('success', t('su_done', $res['login']));
		nu_redirect(nu_url('login'));
	}
	nu_center_start(t('su_link'), t('su_pw_sub', (string)$r['email']), 'bi-person-plus');
	?>
	<?php if (isset($errors['form'])): ?><div class="alert alert-danger py-2" role="alert" id="suErr"><?= h($errors['form']) ?></div><?php endif; ?>
	<form method="post" action="<?= h(nu_url('signup', ['r' => $rid, 't' => $tok])) ?>" id="suPwForm" novalidate>
		<?= nu_csrf_field() ?>
		<input type="text" class="d-none" name="username" value="<?= h((string)$r['email']) ?>" autocomplete="username" readonly>
		<?php foreach (['new' => 'pw_new', 'confirm' => 'pw_confirm'] as $f => $label): ?>
			<div class="mb-3">
				<label class="form-label" for="su_<?= $f ?>"><?= h(t($label)) ?></label>
				<div class="input-group<?= isset($errors[$f]) ? ' has-validation' : '' ?>">
					<input type="password" class="form-control<?= nu_invalid($errors, $f) ?>" id="su_<?= $f ?>" name="<?= $f ?>" autocomplete="new-password" required<?= $f === 'new' ? ' autofocus' : '' ?>>
					<button class="btn btn-outline-secondary" type="button" data-pw-toggle="#su_<?= $f ?>" aria-label="<?= h(t('show_password')) ?>"><i class="bi bi-eye"></i></button>
					<?= nu_feedback($errors, $f) ?>
				</div>
				<?php if ($f === 'new'): ?><?= NuPwPolicy::rulesHtml('su_new') ?><?php endif; ?>
			</div>
		<?php endforeach; ?>
		<button class="btn btn-primary w-100 py-2" type="submit" id="suCreate"><i class="bi bi-check-lg me-2"></i><?= h(t('su_link')) ?></button>
	</form>
	<?php
	nu_center_end();
	return;
}

// ------------------------------------------------------------------ the form
$code = is_string($_GET['i'] ?? null) ? $_GET['i'] : '';
$invite = $code !== '' ? NuSignup::invitation($code) : null;
if (!$invite && ($code !== '' || NuSignup::settings()['who'] === 'invite')) $note('warning', 'bi-exclamation-triangle', t($code !== '' ? 'su_invite_bad' : 'su_invite_only'), 'suInvite');
[$v, $errors, $sent] = NuSignupPage::ask($invite);
if ($sent) $note('success', 'bi-envelope-check', t('su_sent', $v['email'], NuSignup::HOURS), 'suSent');

nu_center_start(t('su_link'), t('su_sub'), 'bi-person-plus');
?>
<?php if (isset($errors['form'])): ?><div class="alert alert-danger py-2" role="alert" id="suErr"><?= h($errors['form']) ?></div><?php endif; ?>
<form method="post" action="<?= h(nu_url('signup', ['i' => $code])) ?>" id="suForm" novalidate>
	<?= nu_csrf_field() ?>
	<div class="mb-3">
		<label class="form-label" for="suName"><?= h(t('name')) ?></label>
		<input class="form-control<?= nu_invalid($errors, 'name') ?>" id="suName" name="name" value="<?= h($v['name']) ?>" maxlength="50" autocomplete="name" required autofocus>
		<?= nu_feedback($errors, 'name') ?>
	</div>
	<div class="mb-3">
		<label class="form-label" for="suEmail"><?= h(t('user_email')) ?></label>
		<input type="email" class="form-control<?= nu_invalid($errors, 'email') ?>" id="suEmail" name="email" value="<?= h($v['email']) ?>" maxlength="255" autocomplete="email" autocapitalize="off" spellcheck="false" required>
		<?= nu_feedback($errors, 'email') ?>
	</div>
	<?php $uf = NuSignup::fields(); if ($uf): ?>
	<div class="row g-3 mb-3 nuSuFields">
		<?php foreach ($uf as $c => $f) echo NuUserFields::inputHtml(['default_value' => ''] + $f, (string)($v['uf'][$c] ?? ''), $errors['uf_' . $c] ?? null, false); ?>
	</div>
	<?php endif; ?>
	<div class="nuSuWeb" aria-hidden="true"><label for="suWeb">Website</label><input id="suWeb" name="website" value="" tabindex="-1" autocomplete="off"></div>
	<button class="btn btn-primary w-100 py-2" type="submit" id="suSend"><i class="bi bi-send me-2"></i><?= h(t('su_send')) ?></button>
</form>
<div class="text-center mt-3"><a class="small text-decoration-none" href="<?= h(nu_url('login')) ?>"><?= h(t('back_to_login')) ?></a></div>
<?php
nu_center_end();
