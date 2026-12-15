<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/*
 * AI assistant of the procedure editor (core/nuprocai.php, assets/js/nuprocai.js) – JSON, POST only:
 *   prompt  request, code, part, from, to, js, test, tables (JSON), ref, rows, first, mode, proc → {ok, prompt}
 *   check   code                                                                           → {ok, syntax, warnings}
 *   tables  code                                                                           → {ok, tables}  (tables the code names)
 * Nothing is written: the page applies a proposal to its editor, the user saves.
 */
if (!nu_is_post()) nu_json(['ok' => false, 'error' => 'POST'], 405);
if (!NuProcAi::canUse()) nu_json(['ok' => false, 'error' => t('aip_err_not_allowed')], 403);
$action = nu_post('action');
$code = (string)($_POST['code'] ?? '');
if (strlen($code) > NuProcAi::MAX_CODE) nu_json(['ok' => false, 'error' => t('pai_too_big')], 413);

if ($action === 'prompt') {
	$tables = json_decode((string)($_POST['tables'] ?? '[]'), true);
	nu_json(['ok' => true, 'prompt' => NuProcAi::prompt([
		'request' => (string)($_POST['request'] ?? ''), 'code' => $code, 'part' => (string)($_POST['part'] ?? ''),
		'from' => (int)($_POST['from'] ?? 0), 'to' => (int)($_POST['to'] ?? 0), 'js' => (string)($_POST['js'] ?? ''),
		'test' => nu_post('test_on') === '1' ? (string)($_POST['test'] ?? '') : '', 'tables' => is_array($tables) ? $tables : [],
		'ref' => nu_post('ref') === '1', 'rows' => nu_post('rows') === '1', 'first' => nu_post('first') === '1',
		'mode' => nu_post('mode'), 'proc' => (string)($_POST['proc'] ?? ''),
	])]);
}
if ($action === 'check') nu_json(['ok' => true] + NuProcAi::check($code));
if ($action === 'tables') nu_json(['ok' => true, 'tables' => NuProcAi::tablesIn($code)]);
nu_json(['ok' => false, 'error' => '?'], 400);
