<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * Can an edit form be sent now? GET ?p=alive → {ok: true, user, name, csrf, reauth: the password was last entered too long ago for pages that ask for it,
 * max: bytes a form may have here, 0 = no limit, big: what to say about a larger one}. Asked before the form leaves the page (nuapp.js) – an ended session
 * (the router answers 401) or an update in progress (503) must not cost what was typed. The token is only readable for pages of this site.
 */
if (in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin', ['cross-site', 'same-site'], true)) nu_json(['ok' => false], 403);
$u = NuAuth::user();
nu_json(['ok' => true, 'user' => (string)$u['id'], 'name' => (string)($u['login'] ?? ''), 'csrf' => nu_csrf_token(), 'reauth' => !NuSecurity::recentAuth(), 'max' => NuPostData::maxBytes(), 'big' => NuPostData::tooBig()]);
