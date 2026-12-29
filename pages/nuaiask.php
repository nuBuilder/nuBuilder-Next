<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * "Ask AI" (core/nuaiprovider.php, assets/js/nuaiask.js): the AI dialogues send their prompt to a configured AI service.
 *   unlock  provider, password                          → {ok, error}             a password-protected configuration, once per session
 *   ask     provider, feature, prompt[, prev, errors[]] → {ok, text, error, note} prev + errors = the automatic correction round
 *           history = JSON [[user|assistant, text], …] of a conversation before this prompt (procedure assistant): the first
 *           turn and the last HISTORY_KEEP messages are sent
 * The answer is only handed to the dialogue, which checks it as a pasted answer – nothing is applied here.
 */
header('Content-Type: application/json; charset=utf-8');
$out = static function (array $d, int $code = 200): never { nu_json($d, $code); };
if (!nu_is_post()) $out(['ok' => false, 'error' => 'POST'], 405);
$feature = nu_post('feature');
if (!NuAiProvider::featureAllowed($feature)) $out(['ok' => false, 'error' => t('aip_err_not_allowed')], 403);
$id = nu_post('provider');
$action = nu_post('action');

if ($action === 'unlock') {
	$e = NuAiProvider::unlock($id, (string)($_POST['password'] ?? ''));
	$out(['ok' => $e === '', 'error' => $e]);
}
if ($action === 'ask') {
	$messages = [];
	$hist = json_decode((string)($_POST['history'] ?? ''), true);
	if (is_array($hist)) {
		foreach ($hist as $m) {
			if (is_array($m) && in_array($m[0] ?? '', ['user', 'assistant'], true) && is_string($m[1] ?? null) && trim($m[1]) !== '') $messages[] = [$m[0], $m[1]];
		}
		if (count($messages) > 9) $messages = array_merge(array_slice($messages, 0, 2), array_slice($messages, -8));
		while ($messages && end($messages)[0] === 'user') array_pop($messages);   // the request alternates: … assistant, user
	}
	$messages[] = ['user', (string)($_POST['prompt'] ?? '')];
	$prev = (string)($_POST['prev'] ?? '');
	$errors = array_values(array_filter(array_map('strval', (array)($_POST['errors'] ?? [])), static fn($x) => (string)$x !== ''));
	if ($prev !== '' && $errors) { $messages[] = ['assistant', $prev]; $messages[] = ['user', NuAiProvider::fixMessage($errors)]; }
	$d = NuAiProvider::get($id);
	session_write_close();                                            // a long request must not block the user's other pages
	nu_time_limit(($d['timeout'] ?? 180) + 30);
	$r = NuAiProvider::ask($id, $messages, $feature);
	$out(['ok' => $r['ok'], 'text' => $r['text'], 'error' => $r['ok'] ? '' : $r['error'], 'note' => $r['ok'] ? $r['error'] : '', 'tokens' => $r['in'] + $r['out'], 'ms' => $r['ms']]);
}
$out(['ok' => false, 'error' => '?'], 400);
