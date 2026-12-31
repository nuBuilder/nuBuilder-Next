<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * Search list for Ctrl+K and the start page search (core/nupalette.php): admin pages for administrators, the own tiles for everybody else. GET, JSON.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!NuAuth::user()) {
	http_response_code(403);
	exit(json_encode(['ok' => false]));
}
exit(json_encode(['ok' => true, 'items' => NuPalette::items()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
