"""Part of rental.py: the forms with their list columns, rules and code."""
from rental_base import (
    B_CON, B_EQ, B_INV, B_PRIO, B_WOR, BID, BRANCH, DT, DTT, HAN, N0, N2, NAME, OID, PRIO, ST_CON, ST_EQ, ST_INV, ST_WOR, TYPE_WOR,
    add, area, badge, box, btn, case, date, form, html, js, look, num, rows, rule, run, sel, sub, txt)
from rental_data import numbers

# ------------------------------------------------------------------ start form
LEVELS = ['rnt_counter', 'rnt_warehouse', 'rnt_technician', 'rnt_customer']
HOME_CSS = """/* the globeadmin has no first name and no access level: the greeting leaves those parts out */
.rntWho:has(> b:empty), .rntAs:has(> code:empty) { display: none; }
.rntIntro h1 { font-size: 1.6rem; margin: 0 0 .25rem; }
.rntLook { border: 1px solid var(--bs-border-color); border-radius: .6rem; padding: 1rem 1.25rem; }
.rntLook h3 { font-size: 1rem; margin: 0 0 .5rem; }
.rntLook li { margin-bottom: .35rem; }"""


def L(f, label):
    return f"""<a href="#" onclick="nuForm('{f}', ''); return false;">{label}</a>"""


HOME_LOOK = ('<div class="rntLook"><h3>What to look at</h3><ul>'
    f'<li>{L("rntcontract", "Contracts")}: the list as a <b>calendar</b> (button <i>Calendar</i>; drag a reservation to other days), row details ▸, filters, badges and a row of totals. In the record, '
    'customer, period and total stay above the tabs – <b>objects on all tabs</b>.</li>'
    '<li><b>Double booking</b>: reserve a machine that is out in the same days – <i>Before Save</i> names the contract that has it.</li>'
    '<li><b>Approval</b>: a discount over 10 % goes to the manager, who answers it in the bell.</li>'
    f'<li>{L("rnthandover", "Handovers")}: made for the phone – photos, a checklist, and a damaged machine gets a work order by itself.</li>'
    f'<li>{L("rntequipment", "Equipment")}: content boxes that fold, a picture, a QR code that opens the record, badges and the history of a machine.</li>'
    f'<li>{L("rntinvoice", "Invoices")}: grouped by status with subtotals, the PDF one click away, two shared pivots.</li>'
    f'<li>{L("rntboard", "Availability board")}: a <b>custom page</b> – one row per machine, the days across; drag over free days to reserve.</li>'
    '<li><b>Connections</b>, switched off: a webhook that reports handovers and a REST API client for a web shop (help page <i>Board and connections</i>).</li>'
    '<li><b>Roles</b>: sign in as Carl, Wanda, Theo, Mona and Bella (<i>Sample data</i> → <i>Logins</i>) – each has an own start page.</li></ul></div>')
# one tour per role: each step names a page, what is framed on it, and two sentences. RNT.* = records the user may open (Before Edit)
HOME_BE = """
// Before Edit: who is looking, and records this user may open – for the guided tour
$lv = '#ACCESS_LEVEL_CODE#';
$br = in_array('#USER_RNT_BRANCH#', ['North', 'South'], true) ? '#USER_RNT_BRANCH#' : 'North';
$first = static fn(string $sql, array $p = []): string => (string) (db_fetch_row(nuRunQuery($sql, $p))[0] ?? '');
$own = $lv === 'rnt_customer' ? " AND con_rnt_customer_id IN (SELECT rnt_customer_id FROM rnt_customer WHERE cus_user_id = '#USER_ID#')" : '';
nuAddJavascript('window.RNT = ' . json_encode([
    'level' => $lv,
    'tour' => ($_GET['tour'] ?? '') === '1',                       // opened with the tile "Guided tour"
    'contract' => $first("SELECT MIN(rnt_contract_id) FROM rnt_contract WHERE con_status IN ('reserved', 'out')" . ($own !== '' ? $own : ' AND con_branch = ?'), $own !== '' ? [] : [$br]),
    'machine' => $first("SELECT MIN(rnt_equipment_id) FROM rnt_equipment WHERE eqp_branch = ?", [$br]),
    'order' => $first("SELECT MIN(rnt_workorder_id) FROM rnt_workorder WHERE wor_status <> 'done'"),
]) . ';');"""
TOUR_JS = """// the guided tour: a list of steps per role for nuNextTour() (nuBuilder Forte has no tour – the button is hidden there)
window.rntTour = function () {
\tvar home = 'p=form&f=rnthome', list = 'p=form&f=rntcontract', con = list + '&r=' + RNT.contract, step = {
\t\tdash: {page: home, el: '[data-nu-dashboard]', title: 'Your day', text: 'A dashboard for your role. A click on a number or a row opens the records behind it.'},
\t\tlist: {page: list, el: '#nuBrowseTable', title: 'Contracts', text: 'Click a title to sort, use the filters, open a row. The arrow in front of a row shows its machines, handovers and invoices.'},
\t\tcal: {page: list, el: '#nuCalendarOpen', title: 'The same list as a calendar', text: 'The button Calendar shows the contracts by day. A reservation can be dragged to other days.'},
\t\tadd: {page: list, el: '#nuAddButton', title: 'A new contract', text: 'Customer, days, machines – the price follows while you type. More than 10 % discount goes to the manager.'},
\t\thead: {page: con, el: ['#con_head', '.nuAllTabs'], title: 'Always in view', text: 'Customer, days, status and total stay above the tabs, whichever tab is open.'},
\t\titems: {page: con, tab: 'Machines', el: '#con_items', title: 'The machines', text: 'A machine that is booked on one of these days is refused – saving names the other contract.'},
\t\thand: {page: con, tab: 'Handovers', el: '#con_handovers', title: 'Handover and return', text: 'Hand over and Take back open a form made for the phone: checklist, photos, damage.'},
\t\tboard: {page: 'p=form&f=rntboard', el: '#nuPageFrame', title: 'The availability board', text: 'One row per machine, the days across. Drag over free days to reserve, or ask at the top who is free.'},
\t\tlook: {page: 'p=form&f=rntboard', el: '#nuPageFrame', title: 'The availability board', text: 'One row per machine of your branch, the days across. A bar is a contract, a striped bar is in the workshop.'},
\t\tmach: {page: 'p=form&f=rntequipment&r=' + RNT.machine, el: ["#eqp_box_more", ".nuTab"], title: 'A machine', text: 'The QR code opens this record on the phone. The tabs show its documents, contracts and work orders.'},
\t\twork: {page: 'p=form&f=rntworkorder&r=' + RNT.order, el: '#wor_status', title: 'A work order', text: 'Take it, repair, write down the result and set it to Done – the machine is available again.'},
\t\torders: {page: 'p=form&f=rntworkorder', el: '#nuBrowseTable', title: 'Work orders', text: 'The most urgent are on top. Damage reports of the warehouse arrive here by themselves.'},
\t\tinv: {page: 'p=form&f=rntinvoice', el: '#nuBrowseTable', title: 'Invoices', text: 'Grouped by status with subtotals. The red symbol opens the invoice as PDF.'},
\t\tbell: {page: home, el: ['#nuBell', '.navbar-toggler'], title: 'The bell', text: 'Discounts over 10 % arrive here with the buttons Approve and Refuse. Two are waiting right now. On a phone the bell is in the menu.'},
\t\tnews: {page: home, el: ['#nuBell', '.navbar-toggler'], title: 'The bell', text: 'Messages for you arrive here, for example the answer of the manager or a damage report.'},
\t\tmycon: {page: list, el: '#nuBrowseTable', title: 'Your contracts', text: 'Only yours – another customer sees only theirs.'},
\t\tmyrec: {page: con, el: '#con_items', tab: 'Machines', title: 'What you rented', text: 'The machines of this contract, the days and the price.'},
\t\tmyinv: {page: 'p=form&f=rntinvoice', el: '#nuBrowseTable', title: 'Your invoices', text: 'The red symbol opens the invoice as PDF.'},
\t\tend: {page: home, el: '#home_tour', title: 'That was the tour', text: 'Start it again with this button. F1 opens the help for the page you are on.'}
\t}, tours = {
\t\trnt_counter: ['dash', 'board', 'list', 'cal', 'add', 'head', 'items', 'inv', 'news', 'end'],
\t\trnt_warehouse: ['dash', 'look', 'list', 'hand', 'mach', 'end'],
\t\trnt_technician: ['dash', 'orders', 'work', 'mach', 'news', 'end'],
\t\trnt_customer: ['dash', 'mycon', 'myrec', 'myinv', 'end']
\t}, all = ['dash', 'bell', 'board', 'list', 'cal', 'head', 'items', 'hand', 'mach', 'orders', 'inv', 'end'];
\tnuNextTour((tours[RNT.level] || all).map(function (k) { return step[k]; }));
};
if (typeof nuNextTour !== 'function') nuHide('home_tour');
else if ((window.RNT || {}).tour) {                                // the tile "Guided tour" of the start pages
\thistory.replaceState(null, '', location.href.replace(/([?&])tour=1&?/, '$1').replace(/[?&]$/, ''));
\trntTour();
}"""


def cond(lv):
    return "SELECT CASE WHEN '#ACCESS_LEVEL_CODE#' = '" + lv + "' THEN 0 ELSE 2 END"


other = "SELECT CASE WHEN '#ACCESS_LEVEL_CODE#' IN ('" + "', '".join(LEVELS) + "') THEN 2 ELSE 0 END"
form('rnt_home', 'Rental: start', 'launch', nunext={'help': 'rnt_help'}, css=HOME_CSS, edit_js=TOUR_JS, hooks={'BE': HOME_BE}, tabs=[('Main', [
    html('home_intro', 1, '<div class="rntIntro"><h1>Equipment rental</h1><p>Hello<span class="rntWho"> <b>#USER_FIRST_NAME#</b></span><span class="rntAs"> – signed in as <code>#ACCESS_LEVEL_CODE#</code></span>.</p></div>', span=9),
    btn('home_tour', 'Guided tour', 1, 3, 'rntTour();'),
    run('home_contracts', 'Contracts', 2, 3, 'rntcontract'),
    run('home_new', 'New contract', 2, 3, 'rntcontract', '-1', access='9', sob_all_access_condition="SELECT CASE WHEN '#ACCESS_LEVEL_CODE#' IN ('rnt_warehouse', 'rnt_technician', 'rnt_customer') THEN 2 ELSE 0 END"),
    run('home_handover', 'Hand over / take back', 2, 3, 'rnthandover', '-1', access='9', sob_all_access_condition="SELECT CASE WHEN '#ACCESS_LEVEL_CODE#' IN ('rnt_technician', 'rnt_customer') THEN 2 ELSE 0 END"),
    run('home_equipment', 'Equipment', 2, 3, 'rntequipment', access='9', sob_all_access_condition="SELECT CASE WHEN '#ACCESS_LEVEL_CODE#' = 'rnt_customer' THEN 2 ELSE 0 END"),
    *[html('home_dash_' + lv[4:], 3, f'<div data-nu-dashboard="{lv}"></div>', access='9', sob_all_access_condition=cond(lv)) for lv in LEVELS],
    html('home_dash_manager', 3, '<div data-nu-dashboard="rnt_manager"></div>', access='9', sob_all_access_condition=other),
    html('home_look', 4, HOME_LOOK, access='9', sob_all_access_condition="SELECT CASE WHEN '#ACCESS_LEVEL_CODE#' = 'rnt_customer' THEN 2 ELSE 0 END"),
])])

# ------------------------------------------------------------------ categories
form('rnt_category', 'Rental: categories', table='rnt_category', title='#cat_name#|New category', nunext={'help': 'rnt_help_service'},
    sql='SELECT * FROM rnt_category ORDER BY cat_name',
    columns=[('Category', 'cat_name', 260, {}), ('Service every (days)', 'cat_service_days', 150, {'align': 'r'}),
        ('Machines', '(SELECT COUNT(*) FROM rnt_equipment WHERE eqp_rnt_category_id = rnt_category_id)', 110, {'align': 'r', 'total': 'sum'}),
        ('Active', 'cat_active', 100, {'badge': [{'equals': '1', 'label': 'Active', 'bg': '#d1e7dd', 'color': '#0f5132'}, {'default': True, 'label': 'Inactive', 'bg': '#e2e3e5', 'color': '#41464b'}]})],
    tabs=[('Main', [txt('cat_name', 'Name', 1, 6, must='2'), num('cat_service_days', 'Service every (days)', 1, 3, N0, must='1'), txt('cat_active', 'Active', 1, 3, kind='checkbox', w=20)])],
    hooks={'BD': """
// Before Delete: a category that is still used stays
$n = (int) (db_fetch_row(nuRunQuery('SELECT COUNT(*) FROM rnt_equipment WHERE eqp_rnt_category_id = ?', ['#RECORD_ID#']))[0] ?? 0);
if ($n > 0) {
    nuDisplayError($n . ' machines belong to this category.');
}"""})

# ------------------------------------------------------------------ equipment: fixed positions, content boxes that fold
EQ_BOX = {'fold': True, 'phone': True}


def at(o, left, top, **k):
    return {**{a: b for a, b in o.items() if a not in ('row', 'span')}, 'left': left, 'top': top, **k}


form('rnt_document', 'Rental: documents', 'subform', table='rnt_document', sql='SELECT * FROM rnt_document ORDER BY doc_valid_until', tabs=[('Main', [
    at(txt('doc_title', 'Document', 1, 5, w=220), 10, 10), at(date('doc_valid_until', 'Valid until', 1, 3), 240, 10), at(txt('doc_file', 'File', 1, 4, kind='file', w=260, h=60), 380, 10)])])
form('rnt_eq_rental', 'Rental: contracts of a machine', 'subform', table='rnt_contract_item', nunext={'layout': 'absolute'},
    sql='SELECT i.* FROM rnt_contract_item i JOIN rnt_contract c ON c.rnt_contract_id = i.cit_rnt_contract_id ORDER BY c.con_start DESC', tabs=[('Main', [
    at(look('cit_rnt_contract_id', 'Contract', 1, 6, 'rnt_contract', 'con_number', 'cus_name', w=80, dw=240), 10, 10),
    at({'type': 'display', 'id': 'eqr_period', 'label': 'Period', 'sob_display_sql': "SELECT CONCAT(SUBSTRING(CAST(con_start AS CHAR(10)), 9, 2), '.', SUBSTRING(CAST(con_start AS CHAR(10)), 6, 2), '.', SUBSTRING(CAST(con_start AS CHAR(10)), 1, 4), ' – ', SUBSTRING(CAST(con_end AS CHAR(10)), 9, 2), '.', SUBSTRING(CAST(con_end AS CHAR(10)), 6, 2), '.', SUBSTRING(CAST(con_end AS CHAR(10)), 1, 4)) FROM rnt_contract WHERE rnt_contract_id = '#cit_rnt_contract_id#'", 'w': 190}, 360, 10),
    at({'type': 'display', 'id': 'eqr_status', 'label': 'Status', 'sob_display_sql': 'SELECT ' + case('con_status', ST_CON) + " FROM rnt_contract WHERE rnt_contract_id = '#cit_rnt_contract_id#'", 'w': 150}, 560, 10),  # skipcq: BAN-B608 – fixed text of the sample, written to a file and never run here
    at(num('cit_amount', 'Amount', 1, 2), 720, 10)])])
form('rnt_eq_service', 'Rental: work orders of a machine', 'subform', table='rnt_workorder', nunext={'layout': 'absolute'}, sql='SELECT * FROM rnt_workorder ORDER BY wor_due DESC', tabs=[('Main', [
    at(txt('wor_number', 'Number', 1, 2, w=80), 10, 10), at(txt('wor_title', 'Work', 1, 5, w=300), 100, 10), at(sel('wor_status', 'Status', 1, 2, ST_WOR, w=120), 410, 10),
    at(date('wor_due', 'Due', 1, 2), 540, 10), at(num('wor_cost', 'Cost', 1, 2), 680, 10)])])
form('rnt_equipment', 'Rental: equipment', table='rnt_equipment', title='#eqp_number# – #eqp_name#|New machine',
    nunext={'layout': 'absolute', 'help': 'rnt_help_service', 'audit': True, 'recycle': {'days': 90}, 'tile_icon': 'bi-truck-front',
        '_late': lambda: {'details': {'cols': True, 'subs': ['eqp_rentals', 'eqp_service'], 'mode': 'one'}}},
    sql="""SELECT e.*, c.cat_name FROM rnt_equipment e
LEFT JOIN rnt_category c ON c.rnt_category_id = e.eqp_rnt_category_id
WHERE '#USER_RNT_BRANCH#' NOT IN ('North', 'South') OR '#ACCESS_LEVEL_CODE#' <> 'rnt_warehouse' OR e.eqp_branch = '#USER_RNT_BRANCH#'
ORDER BY e.eqp_number""",
    columns=[('Number', 'eqp_number', 90, {}), ('Name', 'eqp_name', 240, {}), ('Category', '(SELECT cat_name FROM rnt_category WHERE rnt_category_id = eqp_rnt_category_id)', 190, {'filter': True}),
        ('Branch', 'eqp_branch', 90, {'filter': True}), ('Status', case('eqp_status', ST_EQ), 130, {'filter': True, 'badge': B_EQ}), ('Day rate', 'eqp_day_rate', 110, {'align': 'r', 'format': N2}),
        ('Next service', 'eqp_next_service', 120, {'format': DT}), ('Serial number', 'eqp_serial', 0, {})],
    browse_js="""// service due within a week: an orange date, overdue: red (column 6 = Next service, 4 = Status)
if (window.nuNext) nuBrowseStyleBadge(6, [
  {test: function (v, row) { return rntDays(v) < 0 && row[4] !== 'Retired'; }, bg: '#f8d7da', color: '#842029', icon: 'alarm', title: 'overdue'},
  {test: function (v, row) { return rntDays(v) <= 7 && row[4] !== 'Retired'; }, bg: '#ffe5d0', color: '#984c0c', icon: 'wrench', title: 'due within a week'},
  {default: true, badge: false}
]);
function rntDays(v) {
  var m = String(v).match(/(\\d+)\\.(\\d+)\\.(\\d+)/);
  return m ? Math.round((new Date(+m[3], m[2] - 1, +m[1]) - new Date().setHours(0, 0, 0, 0)) / 864e5) : 9999;
}""",
    css='.rntQr { display: flex; gap: .75rem; align-items: center; } .rntQr img { width: 104px; height: 104px; background: #fff; padding: 4px; border-radius: 4px; }',
    edit_js="""// QR code of the record: print it, stick it on the machine, scan it with the phone
if (!nuIsNewRecord() && window.rntQrScript) {
\tnuLoadScript();
} else {
\tnuHide('eqp_qr');
}
function nuLoadScript() {
\tvar s = document.createElement('script');
\ts.src = window.rntQrScript;
\ts.onload = function () {
\t\tvar q = qrcode(0, 'M');
\t\tq.addData(window.rntQrLink);
\t\tq.make();
\t\tvar i = document.createElement('img');
\t\ti.src = q.createDataURL(4, 0);
\t\ti.alt = 'QR code of ' + nuGetValue('eqp_number');
\t\tdocument.getElementById('rntQrBox').prepend(i);
\t};
\tdocument.head.appendChild(s);
}
if (nuIsNewRecord()) {
\tnuSetValue('eqp_status', 'available');
}""".replace('nuLoadScript', 'rntQr'),
    tabs=[('Machine', [
        box('eqp_box_main', 'Machine', None, left=20, top=12, h=196, container=EQ_BOX),
        at(txt('eqp_number', 'Number', 1, 1, w=90, must='3'), 150, 46, box='eqp_box_main'), at(txt('eqp_name', 'Name', 1, 1, w=270, must='1'), 150, 78, box='eqp_box_main'),
        at(look('eqp_rnt_category_id', 'Category', 1, 1, 'rnt_category', 'cat_name', 'cat_service_days', w=230, dw=34, must='1'), 150, 110, box='eqp_box_main'),
        at(sel('eqp_branch', 'Branch', 1, 1, BRANCH, must='1'), 150, 142, box='eqp_box_main'), at(sel('eqp_status', 'Status', 1, 1, ST_EQ), 150, 174, box='eqp_box_main'),
        at(txt('eqp_photo', 'Picture', 1, 1, kind='file', w=230, h=120), 520, 46, box='eqp_box_main'),
        box('eqp_box_money', 'Money and service', None, left=20, top=222, h=132, container=EQ_BOX),
        at(num('eqp_day_rate', 'Day rate', 1, 1, must='1'), 150, 256, box='eqp_box_money'), at(num('eqp_price', 'Purchase price', 1, 1), 150, 288, box='eqp_box_money'), at(date('eqp_bought', 'Bought', 1, 1), 150, 320, box='eqp_box_money'),
        at(date('eqp_last_service', 'Last service', 1, 1), 520, 256, box='eqp_box_money'), at(date('eqp_next_service', 'Next service', 1, 1), 520, 288, box='eqp_box_money'),
        at(txt('eqp_serial', 'Serial number', 1, 1, w=150), 520, 320, box='eqp_box_money'),
        box('eqp_box_more', 'Notes and QR code', None, left=20, top=368, h=150, container=EQ_BOX),
        at(area('eqp_notes', 'Notes', 1, 1, h=100), 150, 402, box='eqp_box_more', w=300),
        at(html('eqp_qr', 1, '<div class="rntQr" id="rntQrBox"><span>Scan it to open this record on the phone.</span></div>', h=112), 480, 398, box='eqp_box_more', w=270)]),
      ('Documents', [at(sub('eqp_documents', 'Documents', 'rnt_document', 'doc_rnt_equipment_id'), 120, 20)]),
      ('Rentals', [at(sub('eqp_rentals', 'Rentals', 'rnt_eq_rental', 'cit_rnt_equipment_id', edit=False, h=400), 120, 20, w=880)]),
      ('Service', [at(sub('eqp_service', 'Work orders', 'rnt_eq_service', 'wor_rnt_equipment_id', edit=False, h=400), 120, 20, w=860)])],
    hooks={'BE': """
// Before Edit: what the QR code needs – the library is part of nuBuilder Next (nuBuilder Forte shows the text only)
if (defined('NU_QRCODE') && function_exists('nu_asset') && '#RECORD_ID#' !== '-1') {
    $lib = glob(NU_ROOT . '/' . NU_QRCODE . '/*.js');
    if ($lib) {
        nuAddJavascript(
            'window.rntQrScript = ' . json_encode(nu_asset(NU_QRCODE . '/' . basename($lib[0]))) .
            '; window.rntQrLink = ' . json_encode(nu_base_url() . 'index.php?p=form&f=rntequipment&r=#RECORD_ID#') . ';'
        );
    }
}""", 'BD': """
// Before Delete: a machine with contracts is retired, not deleted
$n = (int) (db_fetch_row(nuRunQuery('SELECT COUNT(*) FROM rnt_contract_item WHERE cit_rnt_equipment_id = ?', ['#RECORD_ID#']))[0] ?? 0);
if ($n > 0) {
    nuDisplayError('This machine is part of ' . $n . ' contracts. Set its status to Retired instead.');
}"""})

# ------------------------------------------------------------------ customers
form('rnt_customer', 'Rental: customers', table='rnt_customer', title='#cus_name#|New customer', nunext={'help': 'rnt_help_contract', 'audit': True, 'recycle': {'days': 30},
        'rules': [rule('rntr1', 'A way to reach the customer', [['cus_email', 'empty']], [['cus_phone', 'nempty']], 'Please enter an e-mail address or a phone number.', 'cus_phone'),
                  rule('rntr2', 'Standing discount', None, [['cus_discount', 'le', 10]], 'More than 10 % needs the manager on every contract.', 'cus_discount', 'warn')],
        '_late': lambda: {'details': {'cols': True, 'subs': ['cus_contracts'], 'mode': 'one'}}},
    sql='SELECT * FROM rnt_customer ORDER BY cus_name',
    columns=[('Number', 'cus_number', 90, {}), ('Name', 'cus_name', 230, {}), ('Contact', 'cus_contact', 160, {}), ('Phone', 'cus_phone', 160, {}), ('City', 'cus_city', 140, {'filter': True}),
        ('Contracts', '(SELECT COUNT(*) FROM rnt_contract WHERE con_rnt_customer_id = rnt_customer_id)', 100, {'align': 'r', 'total': 'sum',
            'action': {'t': 'list', 'id': 'rntcontract', 'open': '0', 'pass': 'RNT_CUSTOMER', 'look': 'link'}}), ('E-mail', 'cus_email', 0, {}), ('Notes', 'cus_notes', 0, {})],
    edit_js="if (nuIsNewRecord()) {\n\tnuSetValue('cus_active', 1);\n\tnuSetValue('cus_discount', 0);\n}",
    tabs=[('Customer', [txt('cus_number', 'Number', 1, 2, kind='nuAutoNumber', sob_input_count='212', w=90), txt('cus_name', 'Name', 1, 6, must='1'), num('cus_discount', 'Discount %', 1, 2), txt('cus_active', 'Active', 1, 2, kind='checkbox', w=20),
        txt('cus_contact', 'Contact', 2, 4), txt('cus_email', 'E-mail', 2, 4, kind='email'), txt('cus_phone', 'Phone', 2, 4, kind='tel'),
        txt('cus_street', 'Street', 3, 6), txt('cus_city', 'City', 3, 6, suggest={'src': 'sql', 'sql': "SELECT DISTINCT cus_city FROM rnt_customer WHERE cus_city LIKE CONCAT(#term#, '%') ORDER BY cus_city", 'min': 1, 'max': 8}),
        sel('cus_user_id', 'Login for the customer pages', 4, 6, "SELECT zzzzsys_user_id, sus_name FROM zzzzsys_user WHERE sus_zzzzsys_access_id = 'rnt_customer' ORDER BY sus_name"),
        area('cus_notes', 'Notes', 5, 12)]),
      ('Contracts', [sub('cus_contracts', 'Contracts', 'rnt_cus_contract', 'con_rnt_customer_id', edit=False, h=400)])])
form('rnt_cus_contract', 'Rental: contracts of a customer', 'subform', table='rnt_contract', nunext={'layout': 'absolute'}, sql='SELECT * FROM rnt_contract ORDER BY con_start DESC', tabs=[('Main', [
    at(txt('con_number', 'Number', 1, 2, w=90), 10, 10), at(date('con_start', 'From', 1, 2), 110, 10), at(date('con_end', 'To', 1, 2), 250, 10), at(sel('con_status', 'Status', 1, 2, ST_CON), 390, 10),
    at(num('con_total', 'Total', 1, 2), 560, 10)])])

# ------------------------------------------------------------------ contracts
form('rnt_contract_item', 'Rental: machines of a contract', 'subform', table='rnt_contract_item', nunext={'layout': 'absolute'}, sql='SELECT * FROM rnt_contract_item ORDER BY rnt_contract_item_id', tabs=[('Main', [
    at(look('cit_rnt_equipment_id', 'Machine', 1, 6, 'rnt_equipment', 'eqp_number', 'eqp_name', w=90, dw=280, must='1', sob_lookup_javascript='rntCalc();',
        ab="""
// After Browse: the day rate of the chosen machine goes into the same row (#ROW#)
$e = nuLookupRecord();
nuSetFormValue('#ROW#cit_rate', $e->eqp_day_rate ?? '');"""), 10, 10),
    at(num('cit_rate', 'Day rate', 1, 3, events={'onchange': 'rntCalc();'}), 400, 10), at(num('cit_amount', 'Amount', 1, 3, access='1'), 530, 10)])])
form('rnt_con_handover', 'Rental: handovers of a contract', 'subform', table='rnt_handover', nunext={'layout': 'absolute'}, sql='SELECT * FROM rnt_handover ORDER BY han_at', tabs=[('Main', [
    at(sel('han_type', 'What', 1, 2, HAN, w=130), 10, 10), at(date('han_at', 'When', 1, 3, DTT, w=150), 150, 10), at(txt('han_person', 'Customer\'s person', 1, 3, w=180), 310, 10),
    at(sel('han_condition', 'Condition', 1, 2, 'ok|In order|damaged|Damaged', w=120), 500, 10), at(txt('han_photo1', 'Photo', 1, 2, kind='file', w=200, h=60), 630, 10)])])
form('rnt_con_invoice', 'Rental: invoices of a contract', 'subform', table='rnt_invoice', nunext={'layout': 'absolute'}, sql='SELECT * FROM rnt_invoice ORDER BY inv_date', tabs=[('Main', [
    at(txt('inv_number', 'Number', 1, 2, w=90), 10, 10), at(date('inv_date', 'Date', 1, 2), 110, 10), at(date('inv_due', 'Due', 1, 2), 250, 10), at(num('inv_total', 'Total', 1, 2), 390, 10),
    at(sel('inv_status', 'Status', 1, 2, ST_INV, w=120), 510, 10)])])

CON_JS = """// the browser shows the price while typing; After Save works it out again – the server decides
window.rntNum = function (v) {
\treturn parseFloat(String(v == null ? '' : v).replace(/[^0-9.-]/g, '')) || 0;
};
window.rntDate = function (id) {
\tvar m = String(document.getElementById(id) ? document.getElementById(id).value : '').match(/^(\\d+)\\.(\\d+)\\.(\\d+)$/);
\treturn m ? Date.UTC(+m[3], m[2] - 1, +m[1]) : null;
};
window.rntFmt = function (n) {
\treturn n.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
};
window.rntCalc = function () {
\tvar a = rntDate('con_start'), b = rntDate('con_end'), days = a !== null && b !== null && b >= a ? Math.round((b - a) / 864e5) + 1 : 0, sum = 0;
\tdocument.querySelectorAll('[id^="con_items"][id$="cit_rate"]').forEach(function (el) {
\t\tif (!/^con_items\\d{3}cit_rate$/.test(el.id)) return;
\t\tvar row = el.id.replace('cit_rate', ''), del = document.getElementById(row + 'nuDelete'), rate = rntNum(el.value);
\t\tif (rate === 0) return;
\t\tnuSetValue(row + 'cit_amount', rntFmt(rate * days), 'value', false);
\t\tif (!(del && del.checked && nuGetValue(row + 'cit_rnt_equipment_id') !== '')) sum += rate * days;
\t});
\tnuSetValue('con_days', days, 'value', false);
\tnuSetValue('con_subtotal', rntFmt(sum), 'value', false);
\tnuSetValue('con_total', rntFmt(sum * (1 - rntNum(nuGetValue('con_discount')) / 100)), 'value', false);
};
var st = nuGetValue('con_status'), isNew = nuIsNewRecord();
if (isNew) {
\tif (!nuGetValue('con_branch')) nuSetValue('con_branch', ['North', 'South'].indexOf(window.rntBranch) >= 0 ? window.rntBranch : 'North');
\tif (!nuGetValue('con_delivery')) nuSetValue('con_delivery', 'pickup');
\tif (!nuGetValue('con_discount')) nuSetValue('con_discount', 0);
}
// opened from the availability board: the machine is already chosen (the days come with the address)
var machine = new URLSearchParams(location.search).get('rnt_machine');
if (isNew && machine && /^[\\w-]{1,40}$/.test(machine)) nuGetLookupId(machine, 'con_items000cit_rnt_equipment_id');
// buttons: only where they make sense
if (isNew || st !== 'reserved') nuHide('con_out');
if (isNew || st !== 'out') nuHide('con_in');
// the warehouse only reads contracts, so their buttons are off – but these two open the handover form
['con_out', 'con_in'].forEach(function (f) { nuEnable(f); });
if (isNew || ['reserved', 'approval'].indexOf(st) < 0 || !window.rntMayEdit) nuHide('con_cancel');
if (st !== 'approval' || !nuUserHasPermission('rnt_approve')) { nuHide('con_approve'); nuHide('con_refuse'); }
if (st !== 'returned' || !nuUserHasPermission('rnt_invoice') || window.rntInvoiced) nuHide('con_invoice');
// what is out, returned or cancelled keeps its machines and dates (Before Save checks it as well)
if (!isNew && ['reserved', 'approval'].indexOf(st) < 0) ['con_start', 'con_end', 'con_rnt_customer_id', 'con_discount', 'con_items'].forEach(function (f) { nuDisable(f); });
window.rntHandover = function (type) {
\tnuSetProperty('RNT_CONTRACT', nuRecordId());
\tnuSetProperty('RNT_TYPE', type);
\tnuForm('rnthandover', '-1', '', '');
};"""
CON_BS = """
// Before Save: what may not happen – the prices and the status follow in After Save
$h = nuHash();
$id = '#RECORD_ID#';
$old = $id === '-1' ? [] : (db_fetch_array(nuRunQuery('SELECT * FROM rnt_contract WHERE rnt_contract_id = ?', [$id])) ?: []);
// the value of a field: what the form sends, else the stored one
$get = static fn(string $f): string => array_key_exists($f, $h) && !is_array($h[$f]) ? (string) $h[$f] : (string) ($old[$f] ?? '');
$start = substr($get('con_start'), 0, 10);
$end = substr($get('con_end'), 0, 10);
$machines = [];
$lines = [];
$sf = nuSubformObject('con_items');
$col = array_search('cit_rnt_equipment_id', (array) ($sf->fields ?? []), true);
$rate = array_search('cit_rate', (array) ($sf->fields ?? []), true);
foreach ((array) ($sf->rows ?? []) as $i => $row) {
    if (empty($sf->deleted[$i]) && $col !== false && (string) ($row[$col] ?? '') !== '') {
        $machines[] = (string) $row[$col];
        $lines[] = $row[$col] . '|' . (float) ($row[$rate] ?? 0);
    }
}
if (!$machines) {
    nuDisplayError('Please add at least one machine.');
}
if (count($machines) !== count(array_unique($machines))) {
    nuDisplayError('The same machine is listed twice.');
}
// what is out, returned or cancelled keeps its customer, dates, machines and prices
if (in_array($old['con_status'] ?? '', ['out', 'returned', 'cancelled'], true)) {
    $stored = [];
    foreach (nuRunQuery('SELECT cit_rnt_equipment_id, cit_rate FROM rnt_contract_item WHERE cit_rnt_contract_id = ?', [$id])->fetchAll(PDO::FETCH_OBJ) as $i) {
        $stored[] = $i->cit_rnt_equipment_id . '|' . (float) $i->cit_rate;
    }
    sort($stored);
    sort($lines);
    if ($start !== substr((string) $old['con_start'], 0, 10) || $end !== substr((string) $old['con_end'], 0, 10) || $stored !== $lines
        || $get('con_rnt_customer_id') !== (string) $old['con_rnt_customer_id'] || (float) $get('con_discount') !== (float) $old['con_discount']) {
        nuDisplayError('A contract that is out, returned or cancelled keeps its customer, dates, machines and prices.');
    }
}
if (in_array($old['con_status'] ?? 'reserved', ['reserved', 'approval', ''], true)) {
    foreach (array_unique($machines) as $m) {
        $e = db_fetch_object(nuRunQuery('SELECT eqp_number, eqp_name, eqp_status FROM rnt_equipment WHERE rnt_equipment_id = ?', [$m]));
        if ($e && $e->eqp_status === 'retired') {
            nuDisplayError($e->eqp_number . ' ' . $e->eqp_name . ' is retired.');
        }
        // double booking: another contract has the machine on one of these days (a machine that is not back yet counts until today)
        $c = db_fetch_object(nuRunQuery(
            "SELECT c.con_number, c.con_start, c.con_end, c.con_status FROM rnt_contract_item i JOIN rnt_contract c ON c.rnt_contract_id = i.cit_rnt_contract_id
            WHERE i.cit_rnt_equipment_id = ? AND c.rnt_contract_id <> ? AND c.con_start <= ?
            AND ((c.con_status IN ('approval', 'reserved', 'out') AND c.con_end >= ?) OR (c.con_status = 'out' AND ? <= ?)) ORDER BY c.con_start",
            [$m, $id, $end, $start, $start, date('Y-m-d')]
        ));
        if ($c && $e) {
            nuDisplayError($e->eqp_number . ' ' . $e->eqp_name . ' is already booked: contract ' . $c->con_number . ', ' .
                date('d.m.Y', strtotime((string) $c->con_start)) . ' – ' . date('d.m.Y', strtotime((string) $c->con_end)) . '.');
        }
    }
}"""
CON_AS = """
// After Save: prices and status – worked out here, whatever the browser showed
$id = '#RECORD_ID#';
$c = db_fetch_object(nuRunQuery('SELECT c.*, k.cus_name FROM rnt_contract c LEFT JOIN rnt_customer k ON k.rnt_customer_id = c.con_rnt_customer_id WHERE c.rnt_contract_id = ?', [$id]));
if (!$c || in_array((string) $c->con_status, ['out', 'returned', 'cancelled'], true)) {
    return;
}
$days = max(1, (int) round((strtotime(substr((string) $c->con_end, 0, 10)) - strtotime(substr((string) $c->con_start, 0, 10))) / 86400) + 1);
$sum = $list = 0.0;
$q = nuRunQuery('SELECT i.rnt_contract_item_id, i.cit_rate, e.eqp_day_rate FROM rnt_contract_item i LEFT JOIN rnt_equipment e ON e.rnt_equipment_id = i.cit_rnt_equipment_id WHERE i.cit_rnt_contract_id = ?', [$id]);
foreach ($q->fetchAll(PDO::FETCH_OBJ) as $i) {
    $rate = (string) $i->cit_rate === '' ? (float) $i->eqp_day_rate : (float) $i->cit_rate;
    $sum += $rate * $days;
    $list += (float) $i->eqp_day_rate * $days;
    nuRunQuery('UPDATE rnt_contract_item SET cit_rate = ?, cit_amount = ? WHERE rnt_contract_item_id = ?', [$rate, $rate * $days, $i->rnt_contract_item_id]);
}
$discount = (float) $c->con_discount;
$total = round($sum * (1 - $discount / 100), 2);
// what the customer saves compared with the price list: a lower day rate counts like a discount
$off = $list > 0 ? max($discount, round((1 - $total / $list) * 100, 2)) : $discount;
$approved = (float) $c->con_approved_discount;
if ($off > 10 && nuUserHasPermission('rnt_approve')) {          // the manager's own contract is approved at once
    $approved = $off;
    nuRunQuery('UPDATE rnt_contract SET con_approved_by = ?, con_approved_at = ?, con_approved_discount = ? WHERE rnt_contract_id = ?', ['#USER_ID#', date('Y-m-d H:i:s'), $off, $id]);
}
$status = $off > max(10, $approved) ? 'approval' : 'reserved';
nuRunQuery('UPDATE rnt_contract SET con_days = ?, con_subtotal = ?, con_total = ?, con_status = ? WHERE rnt_contract_id = ?', [$days, $sum, $total, $status, $id]);
// a discount over 10 %: the manager answers in the bell (one open notification per contract – ref)
$ref = 'rnt_contract:' . $id;
if ($status === 'approval' && ((string) $c->con_status !== 'approval' || abs((float) $c->con_total - $total) > 0.004 || (string) $c->con_total === '')) {
    if (function_exists('nuNextNotify')) {
        nuNextNotify([
            'title' => 'Discount ' . rtrim(rtrim(number_format($off, 2), '0'), '.') . ' % on contract ' . $c->con_number,
            'body' => $c->cus_name . ' · total ' . number_format($total, 2) . ' · from #USER_FIRST_NAME# #USER_LAST_NAME#',
            'access_levels' => ['rnt_manager'],
            'level' => 'warning',
            'link' => 'index.php?p=form&f=rntcontract&r=' . $id,
            'ref' => $ref,
            'vars' => ['APPROVE_ID' => $id],
            'actions' => [
                ['label' => 'Approve', 'procedure' => 'rnt_approve', 'style' => 'success', 'comment' => true],
                ['label' => 'Refuse', 'procedure' => 'rnt_refuse', 'style' => 'danger', 'comment_required' => true]
            ]
        ]);
    }
    nuAddJavascript("nuMessage(['Waiting for approval', 'A discount over 10 % needs the manager. The manager was notified.']);");
} elseif ($status === 'reserved' && function_exists('nuNextNotifyDone')) {
    nuNextNotifyDone($ref, 'Settled on the contract');
}"""
form('rnt_contract', 'Rental: contracts', table='rnt_contract', title='Contract #con_number#|New contract',
    nunext={'help': 'rnt_help_contract', 'audit': True, 'alltabs_sticky': True, 'recycle': {'days': 30}, 'tile_icon': 'bi-calendar-check',
        'rules': [rule('rntr3', 'Period', [['con_end', 'nempty']], [['con_end', 'ge', {'f': 'con_start'}]], 'The end cannot be before the start.', 'con_end'),
                  rule('rntr4', 'Discount', [['con_discount', 'nempty']], [['con_discount', 'between', [0, 50]]], 'The discount must be between 0 and 50 %.', 'con_discount'),
                  rule('rntr5', 'Site for a delivery', [['con_delivery', 'eq', 'delivery']], [['con_site', 'nempty']], 'A delivery without a site: where does the machine go?', 'con_site', 'warn')],
        '_late': lambda: {'calendar': {'start': BID['rnt_contract', 'From'], 'end': BID['rnt_contract', 'To'], 'title': BID['rnt_contract', 'Customer'], 'group': BID['rnt_contract', 'Status'], 'view': 'month', 'allday': True, 'edit': True, 'drag': True},
            'details': {'cols': True, 'subs': ['con_items', 'con_handovers', 'con_invoices'], 'mode': 'one'}}},
    sql="""SELECT c.*, k.cus_name, k.cus_user_id FROM rnt_contract c
LEFT JOIN rnt_customer k ON k.rnt_customer_id = c.con_rnt_customer_id
WHERE ('#ACCESS_LEVEL_CODE#' <> 'rnt_customer' OR k.cus_user_id = '#USER_ID#')
  AND ('#ACCESS_LEVEL_CODE#' <> 'rnt_warehouse' OR '#USER_RNT_BRANCH#' NOT IN ('North', 'South') OR c.con_branch = '#USER_RNT_BRANCH#')
  AND ('#RNT_CUSTOMER#' LIKE '#RNT%' OR '#RNT_CUSTOMER#' = '' OR c.con_rnt_customer_id = '#RNT_CUSTOMER#')
ORDER BY c.con_start DESC, c.con_number DESC""",
    columns=[('Number', 'con_number', 90, {}), ('Customer', '(SELECT cus_name FROM rnt_customer WHERE rnt_customer_id = con_rnt_customer_id)', 220, {'filter': True}),
        ('From', 'con_start', 110, {'format': DT}), ('To', 'con_end', 110, {'format': DT}), ('Machines', '(SELECT COUNT(*) FROM rnt_contract_item WHERE cit_rnt_contract_id = rnt_contract_id)', 90, {'align': 'r'}),
        ('Branch', 'con_branch', 90, {'filter': True}), ('Status', case('con_status', ST_CON), 180, {'filter': True, 'badge': B_CON}), ('Total', 'con_total', 120, {'align': 'r', 'format': N2, 'total': 'sum'}),
        ('Site', 'con_site', 0, {}), ('Discount %', 'con_discount', 0, {'format': N2})],
    browse_js="""// not back in time: a red end date (column 3 = To, 6 = Status)
if (window.nuNext) nuBrowseStyleBadge(3, [
  {test: function (v, row) {
    var m = v.match(/(\\d+)\\.(\\d+)\\.(\\d+)/);
    return !!m && row[6] === 'Out' && new Date(+m[3], m[2] - 1, +m[1]) < new Date().setHours(0, 0, 0, 0);
  }, bg: '#dc3545', color: '#fff', icon: 'alarm', title: 'not back yet'},
  {default: true, badge: false}
]);""",
    edit_js=CON_JS,
    css='.nuTotalBig input { font-weight: 600; }',
    tabs=[('Machines', [
        box('con_head', '', 1, alltabs='above'),
        look('con_rnt_customer_id', 'Customer', 1, 4, 'rnt_customer', 'cus_number', 'cus_name', w=70, dw=200, must='1', box='con_head',
            ab="""
// After Browse: the customer's standing discount
$k = nuLookupRecord();
nuSetFormValue('con_discount', $k->cus_discount ?? 0);
nuAddJavascript('setTimeout(rntCalc, 50);');"""),
        date('con_start', 'From', 1, 2, must='1', box='con_head', events={'onchange': 'rntCalc();'}), date('con_end', 'To', 1, 2, must='1', box='con_head', events={'onchange': 'rntCalc();'}),
        sel('con_status', 'Status', 1, 2, ST_CON, access='1', box='con_head'), num('con_total', 'Total', 1, 2, access='1', box='con_head', sob_all_style_type='Class', sob_all_style='nuTotalBig'),
        sub('con_items', 'Machines', 'rnt_contract_item', 'cit_rnt_contract_id', row=2),
        num('con_days', 'Days', 3, 3, N0, access='1'), num('con_subtotal', 'Before discount', 3, 3, access='1'), num('con_discount', 'Discount %', 3, 3, events={'onchange': 'rntCalc();'}),
        btn('con_cancel', 'Cancel contract', 3, 3, "nuConfirmSave ? 0 : 0;")]),
      ('Details', [
        txt('con_number', 'Number', 1, 3, kind='nuAutoNumber', sob_input_count='CON_COUNT', w=90), sel('con_branch', 'Branch', 1, 3, BRANCH, must='1'), sel('con_delivery', 'Delivery', 1, 3, 'pickup|Customer collects|delivery|We deliver'),
        txt('con_site', 'Site', 2, 12, suggest={'src': 'sql', 'sql': "SELECT DISTINCT con_site FROM rnt_contract WHERE con_rnt_customer_id = '#con_rnt_customer_id#' AND con_site LIKE CONCAT('%', #term#, '%') ORDER BY con_site", 'min': 0, 'max': 10}),
        area('con_notes', 'Notes (the customer sees them)', 3, 6), area('con_internal', 'Internal notes', 3, 6),
        box('con_box_approval', 'Approval of the discount', 4), sel('con_approved_by', 'Approved by', 1, 4, "SELECT zzzzsys_user_id, sus_name FROM zzzzsys_user WHERE sus_zzzzsys_access_id = 'rnt_manager'", access='1', box='con_box_approval'),
        date('con_approved_at', 'On', 1, 4, DTT, access='1', box='con_box_approval'), num('con_approved_discount', 'Up to %', 1, 4, access='1', box='con_box_approval'),
        txt('con_approval_note', 'Comment', 2, 12, access='1', box='con_box_approval', w=500),
        run('con_approve', 'Approve', 3, 3, 'rnt_proc_approve', None, 'P', box='con_box_approval'), run('con_refuse', 'Refuse', 3, 3, 'rnt_proc_refuse', None, 'P', box='con_box_approval')]),
      ('Handovers', [btn('con_out', 'Hand over', 1, 3, "rntHandover('out');"), btn('con_in', 'Take back', 1, 3, "rntHandover('in');"), sub('con_handovers', 'Handovers', 'rnt_con_handover', 'han_rnt_contract_id', row=2, edit=False)]),
      ('Invoices', [run('con_invoice', 'Create invoice', 1, 3, 'rnt_proc_invoice', None, 'P'), sub('con_invoices', 'Invoices', 'rnt_con_invoice', 'inv_rnt_contract_id', row=2, edit=False)])],
    hooks={'BE': """
// Before Edit: customers only open their own contracts – also when they type another record id into the address
if ('#ACCESS_LEVEL_CODE#' === 'rnt_customer' && '#RECORD_ID#' !== '-1') {
    $q = nuRunQuery('SELECT k.cus_user_id FROM rnt_contract c JOIN rnt_customer k ON k.rnt_customer_id = c.con_rnt_customer_id WHERE c.rnt_contract_id = ?', ['#RECORD_ID#']);
    if ((string) (db_fetch_row($q)[0] ?? '') !== '#USER_ID#') {
        nuDisplayError('This contract belongs to another customer.');
    }
}
$n = (int) (db_fetch_row(nuRunQuery('SELECT COUNT(*) FROM rnt_invoice WHERE inv_rnt_contract_id = ?', ['#RECORD_ID#']))[0] ?? 0);
nuAddJavascript('window.rntInvoiced = ' . ($n > 0 ? 'true' : 'false') . '; window.rntBranch = ' . json_encode('#USER_RNT_BRANCH#') .
    '; window.rntMayEdit = ' . (in_array('#ACCESS_LEVEL_CODE#', ['rnt_warehouse', 'rnt_technician', 'rnt_customer'], true) ? 'false' : 'true') . ';');""",
        'BS': CON_BS, 'AS': CON_AS, 'BD': """
// Before Delete: only contracts without a handover or an invoice
$a = (int) (db_fetch_row(nuRunQuery('SELECT COUNT(*) FROM rnt_handover WHERE han_rnt_contract_id = ?', ['#RECORD_ID#']))[0] ?? 0);
$b = (int) (db_fetch_row(nuRunQuery('SELECT COUNT(*) FROM rnt_invoice WHERE inv_rnt_contract_id = ?', ['#RECORD_ID#']))[0] ?? 0);
if ($a + $b > 0) {
    nuDisplayError('This contract has handovers or invoices and stays. A reserved contract can be cancelled.');
}"""})

# ------------------------------------------------------------------ availability board: a custom page (apps/rnt_board/, NuPage::BUILTIN)
add('zzzzsys_form', {'zzzzsys_form_id': 'rntboard', 'sfo_type': 'page', 'sfo_code': 'rnt_board', 'sfo_description': 'Rental: availability board', 'sfo_group': 'rnt', 'sfo_status': '1',
    'sfo_json': js({'nunext': {'help': 'rnt_help_connect', 'tile_icon': 'bi-calendar3-range'}})})
add('zzzzsys_nunext_page', {'zzzzsys_nunext_page_id': 'rntboard', 'open_mode': 'iframe', 'iframe_height': '86vh', 'settings': '{\n\t"days_default": 28,\n\t"show_customer": true\n}',
    'note': 'Built in: apps/rnt_board/. Copy the folder to custom/pages/rnt_board/ to change it.', 'updated_by': 'sample'})

# ------------------------------------------------------------------ handover and return (made for the phone)
form('rnt_handover', 'Rental: handovers', table='rnt_handover', title='|New handover', nunext={'help': 'rnt_help_handover', 'audit': True, 'tile_icon': 'bi-phone',
        'rules': [rule('rntr6', 'Damage described', [['han_condition', 'eq', 'damaged']], [['han_damage', 'nempty']], 'Please describe the damage.', 'han_damage'),
                  rule('rntr7', 'Damaged machine', [['han_condition', 'eq', 'damaged']], [['han_rnt_equipment_id', 'nempty']], 'Which machine is damaged?', 'han_rnt_equipment_id'),
                  rule('rntr8', 'Photo of the damage', [['han_condition', 'eq', 'damaged']], [['han_photo1', 'nempty']], 'No photo of the damage yet.', 'han_photo1', 'warn')]},
    sql="""SELECT h.*, c.con_number, c.con_branch, k.cus_name FROM rnt_handover h
JOIN rnt_contract c ON c.rnt_contract_id = h.han_rnt_contract_id
LEFT JOIN rnt_customer k ON k.rnt_customer_id = c.con_rnt_customer_id
WHERE '#ACCESS_LEVEL_CODE#' <> 'rnt_warehouse' OR '#USER_RNT_BRANCH#' NOT IN ('North', 'South') OR c.con_branch = '#USER_RNT_BRANCH#'
ORDER BY h.han_at DESC""",
    columns=[('When', 'han_at', 150, {'format': DTT}), ('What', case('han_type', 'out|Handed over|in|Taken back'), 130, {'filter': True, 'badge': badge(('Handed over', 'orange', 'box-arrow-up-right'), ('Taken back', 'green', 'box-arrow-in-down-left'))}),
        ('Contract', '(SELECT con_number FROM rnt_contract WHERE rnt_contract_id = han_rnt_contract_id)', 100, {}), ('Customer', '(SELECT cus_name FROM rnt_contract JOIN rnt_customer ON rnt_customer_id = con_rnt_customer_id WHERE rnt_contract_id = han_rnt_contract_id)', 230, {}),
        ('Condition', case('han_condition', 'ok|In order|damaged|Damaged'), 130, {'filter': True, 'badge': badge(('In order', 'green', None), ('Damaged', 'red', 'exclamation-triangle'))}), ('By', NAME % 'han_by', 140, {})],
    edit_js="""// only what the chosen answer needs
window.rntShow = function () {
\tvar dmg = nuGetValue('han_condition') === 'damaged';
\t['han_rnt_equipment_id', 'han_damage'].forEach(function (f) { nuShow(f, dmg); });
\tnuShow('han_explained', nuGetValue('han_type') === 'out');
};
// opened from a contract (buttons Hand over / Take back): contract and direction are filled in
var isNew = nuIsNewRecord();
if (isNew) {
\t['han_at', 'han_by'].forEach(function (f) { nuHide(f); });         // filled in when it is saved
\tvar c = nuGetProperty('RNT_CONTRACT'), t = nuGetProperty('RNT_TYPE');
\tif (c && !nuGetValue('han_rnt_contract_id')) nuGetLookupId(c, 'han_rnt_contract_id');
\tif (!nuGetValue('han_type')) nuSetValue('han_type', t === 'in' ? 'in' : 'out');
\tif (!nuGetValue('han_condition')) nuSetValue('han_condition', 'ok');
}
rntShow();
// the phone offers the camera first
['han_photo1_file', 'han_photo2_file'].forEach(function (f) { var el = document.getElementById(f); if (el) el.accept = 'image/*'; });
// a booked handover is a record of what happened
if (!isNew) ['han_rnt_contract_id', 'han_type', 'han_condition', 'han_rnt_equipment_id'].forEach(function (f) { nuDisable(f); });""",
    tabs=[('Handover', [
        look('han_rnt_contract_id', 'Contract', 1, 6, 'rnt_contract', 'con_number', 'cus_name', w=90, dw=230, must='1', ab="""
// After Browse: the machines of the contract for "Damaged machine", the customer's contact as the person
$c = nuLookupRecord();
$p = db_fetch_row(nuRunQuery('SELECT cus_contact FROM rnt_customer WHERE rnt_customer_id = ?', [(string) ($c->con_rnt_customer_id ?? '')]))[0] ?? '';
nuSetFormValue('han_person', $p);
nuAddJavascript("setTimeout(function () { nuRefreshSelectObject('han_rnt_equipment_id'); }, 50);");"""),
        sel('han_type', 'What', 1, 3, HAN, must='1', events={'onchange': 'rntShow();'}), txt('han_person', "Customer's person", 1, 3),
        txt('han_clean', 'Clean', 2, 3, kind='checkbox', w=20), txt('han_complete', 'Accessories complete', 2, 3, kind='checkbox', w=20), txt('han_explained', 'Operation explained', 2, 3, kind='checkbox', w=20),
        sel('han_condition', 'Condition', 3, 3, 'ok|In order|damaged|Damaged', must='1', events={'onchange': 'rntShow();'}),
        sel('han_rnt_equipment_id', 'Damaged machine', 3, 9, "SELECT e.rnt_equipment_id, CONCAT(e.eqp_number, ' ', e.eqp_name) FROM rnt_contract_item i JOIN rnt_equipment e ON e.rnt_equipment_id = i.cit_rnt_equipment_id WHERE i.cit_rnt_contract_id = '#han_rnt_contract_id#' ORDER BY e.eqp_number", w=300),
        area('han_damage', 'Damage', 4, 12), txt('han_photo1', 'Photo', 5, 6, kind='file', h=60), txt('han_photo2', 'Second photo', 5, 6, kind='file', h=60),
        area('han_notes', 'Notes', 6, 12), date('han_at', 'When', 7, 4, DTT, access='1', w=150), sel('han_by', 'By', 7, 4, 'SELECT zzzzsys_user_id, sus_name FROM zzzzsys_user ORDER BY sus_name', access='1')])],
    hooks={'BS': """
// Before Save: the direction must fit the contract's status
if ('#RECORD_ID#' === '-1') {
    $h = nuHash();
    $c = db_fetch_object(nuRunQuery('SELECT con_number, con_status FROM rnt_contract WHERE rnt_contract_id = ?', [(string) ($h['han_rnt_contract_id'] ?? '')]));
    $type = (string) ($h['han_type'] ?? '');
    if ($c && $type === 'out' && $c->con_status !== 'reserved') {
        nuDisplayError('Contract ' . $c->con_number . ' cannot be handed over: only reserved contracts can.');
    }
    if ($c && $type === 'in' && $c->con_status !== 'out') {
        nuDisplayError('Contract ' . $c->con_number . ' cannot be taken back: it is not out.');
    }
}""", 'AS': """
// After Save, once per handover: status of the contract and its machines, a work order for a damaged one
$id = '#RECORD_ID#';
$h = db_fetch_object(nuRunQuery('SELECT h.*, c.con_number FROM rnt_handover h JOIN rnt_contract c ON c.rnt_contract_id = h.han_rnt_contract_id WHERE h.rnt_handover_id = ?', [$id]));
if (!$h || (string) $h->han_booked === '1') {
    return;
}
$now = date('Y-m-d H:i:s');
nuRunQuery('UPDATE rnt_handover SET han_booked = 1, han_at = ?, han_by = ? WHERE rnt_handover_id = ?', [$now, '#USER_ID#', $id]);
$out = $h->han_type === 'out';
nuRunQuery('UPDATE rnt_contract SET con_status = ? WHERE rnt_contract_id = ?', [$out ? 'out' : 'returned', $h->han_rnt_contract_id]);
nuRunQuery(
    'UPDATE rnt_equipment SET eqp_status = ? WHERE rnt_equipment_id IN (SELECT cit_rnt_equipment_id FROM rnt_contract_item WHERE cit_rnt_contract_id = ?)',
    [$out ? 'rented' : 'available', $h->han_rnt_contract_id]
);
if ($h->han_condition === 'damaged' && (string) $h->han_rnt_equipment_id !== '') {
    nuRunQuery("UPDATE rnt_equipment SET eqp_status = 'service' WHERE rnt_equipment_id = ?", [$h->han_rnt_equipment_id]);
    $no = nuUpdateCounter('WOR_OBJECT');
    nuRunQuery(
        "INSERT INTO rnt_workorder (rnt_workorder_id, wor_number, wor_rnt_equipment_id, wor_rnt_handover_id, wor_type, wor_priority, wor_status, wor_due, wor_title, wor_description, created_at, created_by, updated_at, updated_by)
        VALUES (?, ?, ?, ?, 'repair', 'high', 'open', ?, ?, ?, ?, ?, ?, ?)",
        [nuID(), $no, $h->han_rnt_equipment_id, $id, date('Y-m-d', strtotime('+2 days')), 'Damage after rental ' . $h->con_number, $h->han_damage, $now, '#USER_ID#', $now, '#USER_ID#']
    );
    if (function_exists('nuNextNotify')) {
        nuNextNotify(['title' => 'New work order ' . $no . ': damage after rental ' . $h->con_number, 'body' => mb_substr((string) $h->han_damage, 0, 200), 'access_levels' => ['rnt_technician'], 'level' => 'warning']);
    }
    nuAddJavascript("nuMessage(['Damage reported', 'Work order " . $no . " was created and the workshop notified.']);");
}"""})

# ------------------------------------------------------------------ work orders
form('rnt_workorder', 'Rental: work orders', table='rnt_workorder', title='Work order #wor_number#|New work order', nunext={'help': 'rnt_help_service', 'audit': True, 'tile_icon': 'bi-wrench',
        'rules': [rule('rntr9', 'Result', [['wor_status', 'eq', 'done']], [['wor_result', 'nempty']], 'Done – please write down what was done.', 'wor_result')],
        '_late': lambda: {'calendar': {'start': BID['rnt_workorder', 'Due'], 'title': BID['rnt_workorder', 'Work'], 'group': BID['rnt_workorder', 'Status'], 'view': 'month', 'allday': True, 'edit': True, 'drag': True}, 'details': {'cols': True, 'mode': 'one'}}},
    sql="SELECT * FROM rnt_workorder ORDER BY CASE wor_status WHEN 'done' THEN 1 ELSE 0 END, CASE wor_status WHEN 'done' THEN NULL ELSE wor_due END, wor_due DESC",
    columns=[('Number', 'wor_number', 90, {}), ('Machine', "(SELECT CONCAT(eqp_number, ' ', eqp_name) FROM rnt_equipment WHERE rnt_equipment_id = wor_rnt_equipment_id)", 230, {}), ('Work', 'wor_title', 230, {}),
        ('Type', case('wor_type', TYPE_WOR), 110, {'filter': True}), ('Priority', case('wor_priority', PRIO), 100, {'filter': True, 'badge': B_PRIO}), ('Due', 'wor_due', 110, {'format': DT}),
        ('Status', case('wor_status', ST_WOR), 130, {'filter': True, 'badge': B_WOR}), ('Technician', NAME % 'wor_technician_id', 140, {'filter': True}), ('Cost', 'wor_cost', 130, {'align': 'r', 'format': N2, 'total': 'sum'}),
        ('Description', 'wor_description', 0, {}), ('Result', 'wor_result', 0, {})],
    edit_js="""if (nuIsNewRecord()) {
\tif (!nuGetValue('wor_type')) nuSetValue('wor_type', 'repair');
\tif (!nuGetValue('wor_priority')) nuSetValue('wor_priority', 'normal');
\tif (!nuGetValue('wor_status')) nuSetValue('wor_status', 'open');
}
// the button is for an order nobody has started yet, and for people of the workshop
if (nuGetValue('wor_status') !== 'open' || nuIsNewRecord() || !window.rntTech) nuHide('wor_start');""",
    tabs=[('Work order', [
        txt('wor_number', 'Number', 1, 2, kind='nuAutoNumber', sob_input_count='WOR_COUNT', w=90), look('wor_rnt_equipment_id', 'Machine', 1, 6, 'rnt_equipment', 'eqp_number', 'eqp_name', w=90, dw=250, must='1'), sel('wor_type', 'Type', 1, 2, TYPE_WOR, must='1'),
        sel('wor_priority', 'Priority', 1, 2, PRIO, must='1'), txt('wor_title', 'Work', 2, 8, must='1', w=400), date('wor_due', 'Due', 2, 4, must='1'), area('wor_description', 'Description', 3, 12),
        sel('wor_technician_id', 'Technician', 4, 4, "SELECT zzzzsys_user_id, sus_name FROM zzzzsys_user WHERE sus_zzzzsys_access_id = 'rnt_technician' ORDER BY sus_name"), sel('wor_status', 'Status', 4, 4, ST_WOR, must='1'),
        btn('wor_start', 'I take it', 4, 4, "nuSetValue('wor_technician_id', window.rntMe);\nnuSetValue('wor_status', 'progress');\nnuSaveAction();"),
        area('wor_result', 'Result', 5, 12), num('wor_hours', 'Hours', 6, 3), num('wor_cost', 'Cost', 6, 3), date('wor_done_at', 'Done', 6, 3, DTT, access='1', w=150)])],
    hooks={'BE': "// Before Edit: for the button \"I take it\"\nnuAddJavascript('window.rntMe = ' . json_encode('#USER_ID#') . '; window.rntTech = ' . ('#ACCESS_LEVEL_CODE#' === 'rnt_technician' ? 'true' : 'false') . ';');", 'AS': """
// After Save: a finished order makes the machine available again, a service sets the next date
$w = db_fetch_object(nuRunQuery('SELECT * FROM rnt_workorder WHERE rnt_workorder_id = ?', ['#RECORD_ID#']));
if (!$w) {
    return;
}
$e = db_fetch_object(nuRunQuery('SELECT e.eqp_status, c.cat_service_days FROM rnt_equipment e LEFT JOIN rnt_category c ON c.rnt_category_id = e.eqp_rnt_category_id WHERE e.rnt_equipment_id = ?', [$w->wor_rnt_equipment_id]));
if ($w->wor_status === 'progress' && $e && $e->eqp_status === 'available') {
    nuRunQuery("UPDATE rnt_equipment SET eqp_status = 'service' WHERE rnt_equipment_id = ?", [$w->wor_rnt_equipment_id]);
}
if ($w->wor_status === 'done' && (string) $w->wor_done_at === '') {
    nuRunQuery('UPDATE rnt_workorder SET wor_done_at = ? WHERE rnt_workorder_id = ?', [date('Y-m-d H:i:s'), '#RECORD_ID#']);
    if ($w->wor_type === 'service') {
        nuRunQuery('UPDATE rnt_equipment SET eqp_last_service = ?, eqp_next_service = ? WHERE rnt_equipment_id = ?', [
            date('Y-m-d'), date('Y-m-d', strtotime('+' . max(1, (int) ($e->cat_service_days ?? 180)) . ' days')), $w->wor_rnt_equipment_id]);
    }
    $open = (int) (db_fetch_row(nuRunQuery("SELECT COUNT(*) FROM rnt_workorder WHERE wor_rnt_equipment_id = ? AND wor_status = 'progress'", [$w->wor_rnt_equipment_id]))[0] ?? 0);
    if ($open === 0 && $e && $e->eqp_status === 'service') {
        nuRunQuery("UPDATE rnt_equipment SET eqp_status = 'available' WHERE rnt_equipment_id = ?", [$w->wor_rnt_equipment_id]);
    }
}"""})

# ------------------------------------------------------------------ invoices
form('rnt_invoice_item', 'Rental: invoice lines', 'subform', table='rnt_invoice_item', nunext={'layout': 'absolute'}, sql='SELECT * FROM rnt_invoice_item ORDER BY iit_order', tabs=[('Main', [
    at(txt('iit_text', 'Text', 1, 5, w=330), 10, 10), at(num('iit_days', 'Days', 1, 2, N0, w=60), 350, 10), at(num('iit_rate', 'Day rate', 1, 2), 420, 10), at(num('iit_amount', 'Amount', 1, 2), 540, 10)])])
form('rnt_invoice', 'Rental: invoices', table='rnt_invoice', title='Invoice #inv_number#|New invoice', nunext={'help': 'rnt_help_invoice', 'audit': True, 'tile_icon': 'bi-receipt',
        'rules': [rule('rntr10', 'Paid on', [['inv_status', 'eq', 'paid']], [['inv_paid_on', 'nempty']], 'Paid – when? Please enter the date.', 'inv_paid_on')], '_late': lambda: {'details': {'cols': True, 'subs': ['inv_items'], 'mode': 'one'}}},
    sql="""SELECT i.* FROM rnt_invoice i
JOIN rnt_customer k ON k.rnt_customer_id = i.inv_rnt_customer_id
WHERE '#ACCESS_LEVEL_CODE#' <> 'rnt_customer' OR k.cus_user_id = '#USER_ID#'
ORDER BY i.inv_status, i.inv_date DESC, i.inv_number DESC""",
    columns=[('Number', 'inv_number', 90, {}), ('Status', case('inv_status', ST_INV), 120, {'filter': True, 'group': True, 'badge': B_INV}), ('Customer', '(SELECT cus_name FROM rnt_customer WHERE rnt_customer_id = inv_rnt_customer_id)', 230, {'filter': True}),
        ('Date', 'inv_date', 110, {'format': DT}), ('Due', 'inv_due', 110, {'format': DT}), ('Net', 'inv_net', 110, {'align': 'r', 'format': N2, 'total': 'sum'}), ('Total', 'inv_total', 120, {'align': 'r', 'format': N2, 'total': 'sum'}),
        ('PDF', 'inv_number', 60, {'action': {'t': 'report', 'id': 'rnt_rpt_invoice', 'pass': 'RNT_INVOICE', 'look': 'icon', 'icon': 'bi-file-earmark-pdf', 'label': 'Invoice as PDF'}}), ('Paid on', 'inv_paid_on', 0, {'format': DT})],
    tabs=[('Invoice', [
        txt('inv_number', 'Number', 1, 2, kind='nuAutoNumber', sob_input_count='INV_COUNT', w=90, access='1'), look('inv_rnt_customer_id', 'Customer', 1, 5, 'rnt_customer', 'cus_number', 'cus_name', w=70, dw=230, access='1'),
        look('inv_rnt_contract_id', 'Contract', 1, 5, 'rnt_contract', 'con_number', 'cus_name', w=80, dw=200, access='1'),
        date('inv_date', 'Date', 2, 3), date('inv_due', 'Due', 2, 3), sel('inv_status', 'Status', 2, 3, ST_INV), date('inv_paid_on', 'Paid on', 2, 3), sub('inv_items', 'Lines', 'rnt_invoice_item', 'iit_rnt_invoice_id', row=3, edit=False),
        num('inv_net', 'Net', 4, 3, access='1'), num('inv_tax_rate', 'Tax %', 4, 3, access='1'), num('inv_tax', 'Tax', 4, 3, access='1'), num('inv_total', 'Total', 4, 3, access='1'),
        run('inv_pdf', 'Invoice as PDF', 5, 3, 'rnt_rpt_invoice', None, 'R', target='2'), run('inv_mail', 'E-mail to the customer…', 5, 4, 'rnt_proc_mail', None, 'P')])],
    edit_js="if (!nuUserHasPermission('rnt_invoice')) nuHide('inv_mail');",
    hooks={'BE': """
// Before Edit: customers only open their own invoices; the PDF button prints this one (#RNT_INVOICE#)
if ('#ACCESS_LEVEL_CODE#' === 'rnt_customer') {
    $q = nuRunQuery('SELECT k.cus_user_id FROM rnt_invoice i JOIN rnt_customer k ON k.rnt_customer_id = i.inv_rnt_customer_id WHERE i.rnt_invoice_id = ?', ['#RECORD_ID#']);
    if ((string) (db_fetch_row($q)[0] ?? '') !== '#USER_ID#') {
        nuDisplayError('This invoice belongs to another customer.');
    }
}
nuSetProperty('RNT_INVOICE', '#RECORD_ID#');"""})

# counters and the object ids the code names
for t, r in rows:
    if t == 'zzzzsys_object':
        r['sob_input_count'] = {'CON_COUNT': str(numbers['con']), 'WOR_COUNT': str(numbers['wor']), 'INV_COUNT': str(numbers['inv'])}.get(r.get('sob_input_count'), r.get('sob_input_count'))
    if t == 'zzzzsys_php':
        r['sph_php'] = r['sph_php'].replace('WOR_OBJECT', OID['rnt_workorder', 'wor_number'])
    if t == 'zzzzsys_event' and 'nuConfirmSave' in r['sev_javascript']:
        r['sev_javascript'] = "if (confirm('Cancel this contract? Its machines become free.')) nuRunPHPHidden('rnt_cancel');"
