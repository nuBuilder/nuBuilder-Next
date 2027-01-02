<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/* CSV / Excel (?fmt=xlsx) export of a browse list with the current search, sort and filters (needs the "print" right) – started from the print view's CSV dialog. */

NuTranslate::activate();   // texts in the reader's language (zzzzsys_translate)
$meta = NuFormMeta::load((string)($_GET['f'] ?? ''));
if (!$meta || !$meta->hasBrowse()) {
	http_response_code(404);
	nu_fatal(t('form_err_not_found'), '', true);
}
NuAcl::require($meta->id, 'print');
NuAcl::require($meta->id, 'browse');                       // access level "edit only": no list, so no list export either

$state = nu_browse_request();
$hash  = NuHash::forForm($meta, '', [], NuRender::props());          // ?ps= of the browse page
NuPhp::reset();
if (!NuProcedure::hook('nu_before_save', $hash) || !NuPhp::run($meta->php('BB'), $hash, 'Before Browse')) nu_fatal(t('form_error'), implode("\n", array_column(NuPhp::$errors, 'message')), true);
$hash = NuPhp::$hash + $hash;

$max  = 50000;
$process = NuOnProcess::rowsHook($meta->php('BB'), $hash);
// a large export takes a while: no session lock from here on, so the user's other pages go on working – once no code of
// the form runs any more (Before Browse has run; nuOnProcessBrowseRows runs inside the query)
if ($process === null) nu_session_release();
$data = NuBrowse::query($meta, $hash,
	['search' => $state['q'], 'runfilter' => $state['rf'], 'sort' => $state['sort'], 'dir' => $state['dir'], 'page' => 1, 'filters' => $state['flt'],
		'adv' => $state['adv'], 'nosearch' => $state['nsc'], 'searchonly' => $state['sc'], 'all' => $max,
	'process' => $process, 'raw' => NuPrintView::raw($hash), 'totals' => ($_GET['fmt'] ?? '') === 'xlsx']);   // as the print view; Excel gets the row of totals
NuBrowse::dropTempTable();
nu_session_release();
$cut = (int)$data['total'] > count($data['rows']);                        // more rows than one file takes: say so, never leave them out silently
NuLog::write('browse_exported', $meta->code(), '', ['rows' => count($data['rows'])] + ($cut ? ['of' => (int)$data['total']] : []));
$base = ($meta->code() ?: 'export') . ($cut ? '_1-' . count($data['rows']) : '');
if ($cut) {
	NuListExport::cut(count($data['rows']), (int)$data['total']);
	if (($_GET['name'] ?? '') !== '') $_GET['name'] = preg_replace('/\.csv$/i', '', nu_scalar($_GET['name'])) . '_1-' . count($data['rows']);
}

$cols  = array_values(NuPrintView::columns($data['columns'], $hash));   // nuPrintIncludeColumns() / ExcludeColumns() / IncludeHiddenColumns()
$last  = null;
$head = array_map(static fn($c) => NuHtmlClean::cellText((string)$c['title']), $cols);
// Excel: ?fmt=xlsx from the print view's "Export Excel"
if (($_GET['fmt'] ?? '') === 'xlsx' && !empty($data['totals']) && $data['rows']) {
	// the row of totals as the last line (not in CSV: it would come back as a record on a re-import); a sum is the bare number, others carry their name
	$line = []; $any = false;
	foreach ($cols as $c) {
		$tt = $data['totals'][$c['index']] ?? null;
		$line[] = $tt ? ($tt['fn'] === 'sum' ? $tt['text'] : $tt['label'] . ': ' . $tt['text']) : '';
		$any = $any || $tt;
	}
	if ($any) $last = $line;
}
// one line at a time, and each row is given back once it is written: no second copy of a large list
$lines = (static function () use (&$data, $cols, $last): Generator {
	foreach (array_keys($data['rows']) as $i) {
		$r = $data['rows'][$i];
		unset($data['rows'][$i]);
		$line = [];
		foreach ($cols as $c) $line[] = NuHtmlClean::cellText((string)$r['cells'][$c['index']]);   // text of HTML cells
		yield $line;
	}
	if ($last !== null) yield $last;
})();
[$head, $lines] = NuListExport::onlyColumns($head, $lines);   // ?cols= – the columns left in the print view (× hides one)
if (($_GET['fmt'] ?? '') === 'xlsx') NuListExport::writeXlsx($base, $meta->description() ?: $meta->code(), $head, $lines,
	$state['q'] !== '' ? t('search') . ': ' . $state['q'] : '');
// options from the CSV dialog of the print view (sep, head, bom, name) – see core/nulistexport.php
NuListExport::writeCsv($base, $head, $lines);
