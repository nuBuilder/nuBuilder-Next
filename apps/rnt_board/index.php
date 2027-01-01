<?php
defined('NU_PAGE') || exit;
$nu->api(1);

/*
 * Availability board of the sample application "Equipment rental" (custom page rnt_board): one row per machine, the days across.
 * It is an example of a page form – what it shows:
 *   - rights on the server for every request: who may not see contracts gets no board, the warehouse gets its own branch only
 *   - ?action=data answers JSON, read with prepared statements; the script puts every value into the page as text, never as HTML
 *   - settings of the page (design mode → Settings): days_default, show_customer
 * Built in: apps/rnt_board/. To change it, copy the folder to custom/pages/rnt_board/ – the copy takes precedence and updates leave it alone.
 */
/** @var NuPageContext $nu */
$nu->require($nu->can('rnt_contract'), 'The board is for users who may see contracts.');

$u = $nu->user();
$branches = ['North', 'South'];
$own = $nu->hash('#USER_RNT_BRANCH#');                            // custom user field of the sample
$only = $u['access_code'] === 'rnt_warehouse' && in_array($own, $branches, true) ? $own : '';
$mayAdd = $nu->can('rnt_contract', 'add') && !$nu->readOnly();
$maxDays = 62;

if ($nu->action() === 'data') {
	$from = (string)$nu->param('from', '');
	$d = DateTimeImmutable::createFromFormat('!Y-m-d', $from);
	if (!$d || $d->format('Y-m-d') !== $from) $nu->json(['error' => 'from'], 400);
	$days = max(7, min($maxDays, (int)$nu->param('days', '28')));
	$to = $d->modify('+' . ($days - 1) . ' days')->format('Y-m-d');
	$today = date('Y-m-d');
	$nu->releaseSession();

	$where = $only !== '' ? ' AND e.eqp_branch = ?' : '';
	$args = $only !== '' ? [$only] : [];
	$machines = $nu->all("SELECT e.rnt_equipment_id AS id, e.eqp_number AS number, e.eqp_name AS name, e.eqp_branch AS branch, e.eqp_status AS status, e.eqp_day_rate AS rate, c.cat_name AS category
		FROM rnt_equipment e LEFT JOIN rnt_category c ON c.rnt_category_id = e.eqp_rnt_category_id
		WHERE e.eqp_status <> 'retired'" . $where . ' ORDER BY c.cat_name, e.eqp_number', $args);

	// contracts on one of the days; a machine that is not back yet is taken until today
	$bars = [];
	$rows = $nu->all("SELECT i.cit_rnt_equipment_id AS machine, c.rnt_contract_id AS id, c.con_number AS number, c.con_start AS a, c.con_end AS b, c.con_status AS status, k.cus_name AS customer
		FROM rnt_contract_item i JOIN rnt_contract c ON c.rnt_contract_id = i.cit_rnt_contract_id
		JOIN rnt_equipment e ON e.rnt_equipment_id = i.cit_rnt_equipment_id LEFT JOIN rnt_customer k ON k.rnt_customer_id = c.con_rnt_customer_id
		WHERE c.con_status <> 'cancelled' AND c.con_start <= ? AND (c.con_end >= ? OR c.con_status = 'out')" . $where . ' ORDER BY c.con_start', array_merge([$to, $from], $args));
	$names = (bool)$nu->setting('show_customer', true);
	foreach ($rows as $r) {
		$a = substr((string)$r['a'], 0, 10);
		$b = substr((string)$r['b'], 0, 10);
		$late = $r['status'] === 'out' && $b < $today;
		$end = $late ? $today : $b;
		if ($end < $from) continue;
		$bars[] = ['machine' => $r['machine'], 'id' => $r['id'], 'number' => $r['number'], 'from' => $a, 'to' => $b, 'end' => $end, 'late' => $late, 'status' => $r['status'],
			'customer' => $names ? (string)$r['customer'] : ''];
	}
	// machines in the workshop: from today until their open work orders are due
	$shop = $nu->all("SELECT e.rnt_equipment_id AS machine, MAX(w.wor_due) AS due FROM rnt_equipment e LEFT JOIN rnt_workorder w ON w.wor_rnt_equipment_id = e.rnt_equipment_id AND w.wor_status <> 'done'
		WHERE e.eqp_status = 'service'" . $where . ' GROUP BY e.rnt_equipment_id', $args);
	foreach ($shop as $r) {
		$due = max($today, substr((string)$r['due'], 0, 10));
		if ($today <= $to && $due >= $from) $bars[] = ['machine' => $r['machine'], 'id' => '', 'number' => '', 'from' => $today, 'to' => $due, 'end' => $due, 'late' => false, 'status' => 'service', 'customer' => ''];
	}
	$nu->json(['from' => $from, 'days' => $days, 'today' => $today, 'machines' => $machines, 'bars' => $bars]);
}
if ($nu->action() !== '') $nu->notFound();

header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; img-src 'self' data:; font-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'self'");
$boot = [
	'data' => $nu->url(['action' => 'data']), 'today' => date('Y-m-d'), 'add' => $mayAdd, 'branch' => $only,
	'days' => max(7, min($maxDays, (int)$nu->setting('days_default', 28))),
	'contract' => $nu->formUrl('rnt_contract', 'ID'), 'machine' => $nu->can('rnt_equipment') ? $nu->formUrl('rnt_equipment', 'ID') : '',
];
$theme = $nu->theme();
?><!doctype html>
<html lang="en" data-bs-theme="<?= $theme === 'dark' ? 'dark' : 'light' ?>" data-theme="<?= $nu->h($theme) ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= $nu->h($nu->form()['description']) ?></title>
	<link rel="stylesheet" href="<?= $nu->h($nu->vendor('bootstrap', 'css/bootstrap.min.css')) ?>">
	<link rel="stylesheet" href="<?= $nu->h($nu->vendor('bootstrap-icons', 'bootstrap-icons.min.css')) ?>">
	<link rel="stylesheet" href="<?= $nu->h($nu->asset('assets/board.css')) ?>">
</head>
<body data-boot="<?= $nu->h(json_encode($boot, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>">
<main>
	<h1>Availability board</h1>
	<div class="bar" role="toolbar" aria-label="Period">
		<div class="btn-group" role="group" aria-label="Move the period">
			<button type="button" class="btn btn-outline-secondary" id="prev" title="Earlier" aria-label="Earlier"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
			<button type="button" class="btn btn-outline-secondary" id="now">Today</button>
			<button type="button" class="btn btn-outline-secondary" id="next" title="Later" aria-label="Later"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
		</div>
		<strong id="period" aria-live="polite"></strong>
		<select class="form-select" id="days" aria-label="Number of days"><option value="14">2 weeks</option><option value="28">4 weeks</option><option value="56">8 weeks</option></select>
		<select class="form-select" id="category" aria-label="Category"><option value="">All categories</option></select>
		<?php if ($only === ''): ?><select class="form-select" id="branch" aria-label="Branch"><option value="">All branches</option><?php foreach ($branches as $b): ?><option><?= $nu->h($b) ?></option><?php endforeach; ?></select><?php endif; ?>
		<input type="search" class="form-control" id="search" placeholder="Machine or customer" aria-label="Machine or customer" maxlength="60">
	</div>
	<form class="bar free" id="freeForm">
		<span class="fw-semibold">Who is free?</span>
		<label>From <input type="date" class="form-control" id="freeFrom" required></label>
		<label>To <input type="date" class="form-control" id="freeTo" required></label>
		<button class="btn btn-primary" type="submit"><i class="bi bi-search" aria-hidden="true"></i> Show</button>
		<button class="btn btn-outline-secondary" type="button" id="freeOff" hidden>Show all</button>
		<span id="count" class="text-body-secondary" aria-live="polite"></span>
	</form>
	<div class="alert alert-danger" id="error" role="alert" hidden></div>
	<div class="scroll" id="scroll" tabindex="0" role="region" aria-label="Machines and days">
		<table id="board"><thead></thead><tbody></tbody><tfoot></tfoot></table>
	</div>
	<ul class="legend" aria-label="Colours">
		<li><i class="k approval"></i>Waiting for approval</li><li><i class="k reserved"></i>Reserved</li><li><i class="k out"></i>Out</li><li><i class="k late"></i>Not back in time</li>
		<li><i class="k returned"></i>Returned</li><li><i class="k service"></i>In service</li>
	</ul>
	<?php if ($mayAdd): ?><p class="hint text-body-secondary">Drag over free days of a machine (phone: tap the first and the last day) to reserve it.</p>
	<div class="pick" id="pick" role="status" hidden><span id="pickText"></span>
		<a class="btn btn-primary" id="pickGo" target="_top" href="#"><i class="bi bi-plus-lg" aria-hidden="true"></i> New contract</a>
		<button type="button" class="btn btn-outline-secondary" id="pickOff" aria-label="Cancel the selection"><i class="bi bi-x-lg" aria-hidden="true"></i></button></div><?php endif; ?>
</main>
<?= $nu->sdk() ?>
<script src="<?= $nu->h($nu->asset('assets/board.js')) ?>"></script>
</body>
</html>
