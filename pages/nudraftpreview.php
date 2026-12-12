<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

// form drafts: stop the preview of one form (f) or of all (f empty) from the banner / top bar menu, back to the page it came from
if (!nu_is_post()) { nu_redirect(nu_url('home')); }
NuFormDraft::stopPreview((string)nu_post('f'));
nu_redirect(NuAuth::validNext((string)nu_post('back')) ?? nu_url('home'));
