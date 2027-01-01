"""Part of rental.py: procedures, e-mail template, rights, users, start pages, dashboards, reports, help pages, project."""
import re

from rental_base import DT, PRIO, ST_CON, ST_EQ, TABLES, TYPE_WOR, add, case, d, fid, js, php_row, rows
from rental_forms import OID              # the forms come first: their rows and ids are used here

# ------------------------------------------------------------------ procedures

def proc(pid, code, desc, f, text, **more):
    php_row('rnt_proc_' + pid, 'rnt_' + code, desc, text, system=False, **{'sph_zzzzsys_form_id': f, **more})


APPROVE = """
// Answer of the manager: %s – from the button in the bell (APPROVE_ID) or from the contract (RECORD_ID)
if (!nuUserHasPermission('rnt_approve')) {
    nuDisplayError('Only the manager may answer this (permission item rnt_approve).');
    return;
}
$h = nuHash();
$id = (string) ($h['APPROVE_ID'] ?? $h['RECORD_ID'] ?? '');
$c = db_fetch_object(nuRunQuery("SELECT * FROM rnt_contract WHERE rnt_contract_id = ? AND con_status = 'approval'", [$id]));
if (!$c) {
    nuDisplayError('This contract does not wait for an approval any more.');
    return;
}
$note = trim((string) ($h['NOTIFY_COMMENT'] ?? ''));
// what the customer saves compared with the price list, in per cent
$list = (float) db_fetch_row(nuRunQuery('SELECT SUM(e.eqp_day_rate) FROM rnt_contract_item i JOIN rnt_equipment e ON e.rnt_equipment_id = i.cit_rnt_equipment_id WHERE i.cit_rnt_contract_id = ?', [$id]))[0] * (int) $c->con_days;
$off = $list > 0 ? max((float) $c->con_discount, round((1 - (float) $c->con_total / $list) * 100, 2)) : (float) $c->con_discount;
"""
TELL = """
if (function_exists('nuNextNotify')) {
    nuNextNotifyDone('rnt_contract:' . $id, 'Answered on the contract');
    if ((string) $c->created_by !== '' && $c->created_by !== '#USER_ID#') {
        nuNextNotify(['title' => $title, 'body' => $note, 'users' => [$c->created_by], 'level' => $level, 'link' => 'index.php?p=form&f=rntcontract&r=' . $id]);
    }
}
nuAddJavascript("if (window.nuRecordId && nuRecordId() === " . json_encode($id) . ") nuGetBreadcrumb(); else if (window.nuNextDashboardRefresh) nuNextDashboardRefresh();");"""
APPROVE_YES = """
nuRunQuery("UPDATE rnt_contract SET con_status = 'reserved', con_approved_by = ?, con_approved_at = ?, con_approved_discount = ?, con_approval_note = ? WHERE rnt_contract_id = ?",
    ['#USER_ID#', date('Y-m-d H:i:s'), $off, $note, $id]);
$title = 'Approved: contract ' . $c->con_number;
$level = 'success';"""
proc('approve', 'approve', 'Rental: approve the discount of a contract', 'rntcontract', APPROVE % 'the discount is fine' + APPROVE_YES + TELL)
APPROVE_NO = """
$q = nuRunQuery('SELECT i.rnt_contract_item_id, e.eqp_day_rate FROM rnt_contract_item i JOIN rnt_equipment e ON e.rnt_equipment_id = i.cit_rnt_equipment_id WHERE i.cit_rnt_contract_id = ?', [$id]);
foreach ($q->fetchAll(PDO::FETCH_OBJ) as $i) {
    nuRunQuery('UPDATE rnt_contract_item SET cit_rate = ?, cit_amount = ? WHERE rnt_contract_item_id = ?', [$i->eqp_day_rate, (float) $i->eqp_day_rate * (int) $c->con_days, $i->rnt_contract_item_id]);
}
$total = round($list * 0.9, 2);
nuRunQuery("UPDATE rnt_contract SET con_status = 'reserved', con_discount = 10, con_subtotal = ?, con_total = ?, con_approved_by = NULL, con_approved_at = NULL, con_approved_discount = NULL, con_approval_note = ? WHERE rnt_contract_id = ?",
    [$list, $total, $note, $id]);
$title = 'Refused: contract ' . $c->con_number . ' now has 10 % discount';
$level = 'danger';"""
proc('refuse', 'refuse', 'Rental: refuse the discount of a contract (it goes back to 10 %)', 'rntcontract', APPROVE % 'no – list prices and a discount of 10 %' + APPROVE_NO + TELL)
proc('cancel', 'cancel', 'Rental: cancel a contract that is not out yet', 'rntcontract', """
// Button "Cancel contract": its machines are free again
$n = nuRunQuery("UPDATE rnt_contract SET con_status = 'cancelled' WHERE rnt_contract_id = ? AND con_status IN ('reserved', 'approval')", ['#RECORD_ID#'])->rowCount();
if ($n === 0) {
    nuDisplayError('Only a contract that is not out yet can be cancelled.');
    return;
}
if (function_exists('nuNextNotifyDone')) {
    nuNextNotifyDone('rnt_contract:#RECORD_ID#', 'The contract was cancelled');
}
nuAddJavascript('nuGetBreadcrumb();');""")
proc('invoice', 'create_invoice', 'Rental: create the invoice of a returned contract', 'rntcontract', """
// Button "Create invoice" of a contract
if (!nuUserHasPermission('rnt_invoice')) {
    nuDisplayError('You may not create invoices (permission item rnt_invoice).');
    return;
}
$id = '#RECORD_ID#';
$c = db_fetch_object(nuRunQuery("SELECT * FROM rnt_contract WHERE rnt_contract_id = ? AND con_status = 'returned'", [$id]));
if (!$c) {
    nuDisplayError('Only a returned contract can be invoiced.');
    return;
}
if ((int) db_fetch_row(nuRunQuery('SELECT COUNT(*) FROM rnt_invoice WHERE inv_rnt_contract_id = ?', [$id]))[0] > 0) {
    nuDisplayError('This contract has its invoice already.');
    return;
}
$rate = 10;                                            // tax in %
$net = (float) $c->con_total;
$tax = round($net * $rate / 100, 2);
$inv = nuID();
$now = date('Y-m-d H:i:s');
nuRunQuery(
    "INSERT INTO rnt_invoice (rnt_invoice_id, inv_number, inv_rnt_contract_id, inv_rnt_customer_id, inv_date, inv_due, inv_net, inv_tax_rate, inv_tax, inv_total, inv_status, created_at, created_by, updated_at, updated_by)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'open', ?, ?, ?, ?)",
    [$inv, nuUpdateCounter('INV_OBJECT'), $id, $c->con_rnt_customer_id, date('Y-m-d'), date('Y-m-d', strtotime('+30 days')), $net, $rate, $tax, $net + $tax, $now, '#USER_ID#', $now, '#USER_ID#']
);
$n = 0;
$line = function (string $text, $days, $price, float $amount) use ($inv, &$n) {
    $n += 10;
    nuRunQuery('INSERT INTO rnt_invoice_item (rnt_invoice_item_id, iit_rnt_invoice_id, iit_order, iit_text, iit_days, iit_rate, iit_amount) VALUES (?, ?, ?, ?, ?, ?, ?)', [nuID(), $inv, $n, $text, $days, $price, $amount]);
};
$q = nuRunQuery('SELECT i.cit_rate, i.cit_amount, e.eqp_number, e.eqp_name FROM rnt_contract_item i JOIN rnt_equipment e ON e.rnt_equipment_id = i.cit_rnt_equipment_id WHERE i.cit_rnt_contract_id = ? ORDER BY e.eqp_number', [$id]);
foreach ($q->fetchAll(PDO::FETCH_OBJ) as $i) {
    $line($i->eqp_name . ' (' . $i->eqp_number . ')', $c->con_days, $i->cit_rate, (float) $i->cit_amount);
}
if ((float) $c->con_discount > 0) {
    $line('Discount ' . (float) $c->con_discount . ' %', null, null, round($net - (float) $c->con_subtotal, 2));
}
nuAddJavascript("nuForm('rntinvoice', '" . $inv . "');");""")
proc('mail', 'mail_invoice', 'Rental: e-mail an invoice (shows the text; sending is switched off)', 'rntinvoice', """
// Button "E-mail to the customer": the template rnt_mail_invoice, filled in. The sample sends nothing – the addresses are invented.
$send = false;                                         // true = really send it (your own addresses, e-mail settings needed)
$i = db_fetch_object(nuRunQuery('SELECT i.*, k.cus_name, k.cus_contact, k.cus_email FROM rnt_invoice i JOIN rnt_customer k ON k.rnt_customer_id = i.inv_rnt_customer_id WHERE i.rnt_invoice_id = ?', ['#RECORD_ID#']));
$t = nuGetEmailTemplateData('rnt_mail_invoice', '', 'rnt');
if (!$i || !$t || !nuUserHasPermission('rnt_invoice')) {
    nuDisplayError('This invoice cannot be sent.');
    return;
}
$fill = ['[contact]' => $i->cus_contact, '[number]' => $i->inv_number, '[total]' => number_format((float) $i->inv_total, 2), '[due]' => date('d.m.Y', strtotime((string) $i->inv_due))];
$t['to'] = $i->cus_email;
$t['subject'] = strtr((string) $t['subject'], $fill);
$t['body'] = strtr((string) $t['body'], array_map(static fn($v) => htmlspecialchars((string) $v), $fill));
if ($send) {
    nuSendEmailFromTemplate($t);
}
nuAddJavascript('nuMessage(' . json_encode([$send ? 'E-mail sent' : 'Preview – nothing was sent', '<b>To:</b> ' . htmlspecialchars((string) $t['to']) . '<br><b>Subject:</b> ' . htmlspecialchars((string) $t['subject']), $t['body']]) . ');');""")
proc('nightly', 'nightly', 'Rental: work orders for due services, overdue invoices (for the server\'s cron, or the manager\'s tile)', 'rntworkorder', """
// Once a day: php nucron.php run rnt_nightly – or by hand from the manager's start page. Running it twice does no harm.
$today = date('Y-m-d');
$now = date('Y-m-d H:i:s');
$week = date('Y-m-d', strtotime('+7 days'));
$made = [];
$q = nuRunQuery(
    "SELECT e.* FROM rnt_equipment e WHERE e.eqp_status <> 'retired' AND e.eqp_next_service IS NOT NULL AND e.eqp_next_service <= ?
    AND NOT EXISTS (SELECT 1 FROM rnt_workorder w WHERE w.wor_rnt_equipment_id = e.rnt_equipment_id AND w.wor_type = 'service' AND w.wor_status <> 'done') ORDER BY e.eqp_next_service",
    [$week]
);
foreach ($q->fetchAll(PDO::FETCH_OBJ) as $e) {
    nuRunQuery(
        "INSERT INTO rnt_workorder (rnt_workorder_id, wor_number, wor_rnt_equipment_id, wor_type, wor_priority, wor_status, wor_due, wor_title, wor_description, created_at, created_by, updated_at, updated_by)
        VALUES (?, ?, ?, 'service', 'normal', 'open', ?, 'Regular service', 'Regular service by the service interval of the category.', ?, 'nightly', ?, 'nightly')",
        [nuID(), nuUpdateCounter('WOR_OBJECT'), $e->rnt_equipment_id, substr((string) $e->eqp_next_service, 0, 10), $now, $now]
    );
    $made[] = $e->eqp_number . ' ' . $e->eqp_name;
}
$late = nuRunQuery("UPDATE rnt_invoice SET inv_status = 'overdue' WHERE inv_status = 'open' AND inv_due < ?", [$today])->rowCount();
if ($made && function_exists('nuNextNotify')) {
    nuNextNotify(['title' => count($made) . ' machines are due for service', 'body' => implode(', ', $made), 'access_levels' => ['rnt_technician'], 'level' => 'info', 'ref' => 'rnt_service']);
}
echo count($made) . ' work orders created' . ($made ? ': ' . implode(', ', $made) : '') . '. ' . $late . ' invoices are overdue now.';""", sph_run='window')
for t, r in rows:
    if t == 'zzzzsys_php':
        r['sph_php'] = r['sph_php'].replace('INV_OBJECT', OID['rnt_invoice', 'inv_number']).replace('WOR_OBJECT', OID['rnt_workorder', 'wor_number'])

add('zzzzsys_email_template', {'zzzzsys_email_template_id': 'rnt_emt_invoice', 'emt_form_id': 'rntinvoice', 'emt_group': 'rnt', 'emt_category': 'Rental', 'emt_template': '0', 'emt_language': '',
    'emt_description': 'Rental: invoice to the customer', 'emt_code': 'rnt_mail_invoice', 'emt_subject': 'Invoice [number]', 'emt_to': '', 'emt_cc': '', 'emt_bcc': '',
    'emt_body': '<p>Hello [contact],</p><p>thank you for renting from us. Invoice <b>[number]</b> over <b>[total]</b> is due on [due]. You find it with your contracts on your customer page.</p><p>Kind regards<br>Equipment rental</p>'})

# ------------------------------------------------------------------ access levels, rights, users
LEV = {'rnt_counter': 'Rental: counter', 'rnt_warehouse': 'Rental: warehouse', 'rnt_technician': 'Rental: workshop', 'rnt_manager': 'Rental: manager', 'rnt_customer': 'Rental: customer', 'rnt_api': 'Rental: web shop (REST API)'}
for k, v in LEV.items():
    add('zzzzsys_access', {'zzzzsys_access_id': k, 'sal_code': k, 'sal_description': v, 'sal_group': 'rnt', 'sal_zzzzsys_form_id': 'rnthome', 'sal_use_2fa': '0'})
V, W, A, F = 'view', 'write', 'add', 'full'       # print · + save · + add / clone · + delete
RIGHTS = {
    'rnt_counter': {'rnt_board': V, 'rnt_home': V, 'rnt_category': V, 'rnt_equipment': V, 'rnt_document': V, 'rnt_eq_rental': V, 'rnt_eq_service': V, 'rnt_customer': A, 'rnt_cus_contract': V, 'rnt_contract': F, 'rnt_contract_item': F,
        'rnt_con_handover': V, 'rnt_con_invoice': V, 'rnt_handover': A, 'rnt_workorder': V, 'rnt_invoice': W, 'rnt_invoice_item': V},
    'rnt_warehouse': {'rnt_board': V, 'rnt_home': V, 'rnt_category': V, 'rnt_equipment': V, 'rnt_document': V, 'rnt_eq_service': V, 'rnt_eq_rental': V, 'rnt_customer': V, 'rnt_contract': V, 'rnt_contract_item': V, 'rnt_con_handover': V,
        'rnt_con_invoice': V, 'rnt_handover': A},
    'rnt_technician': {'rnt_home': V, 'rnt_category': V, 'rnt_equipment': W, 'rnt_document': F, 'rnt_eq_service': V, 'rnt_workorder': A},
    'rnt_customer': {'rnt_home': V, 'rnt_contract': V, 'rnt_contract_item': V, 'rnt_con_handover': V, 'rnt_con_invoice': V, 'rnt_invoice': V, 'rnt_invoice_item': V},
}
ALL = sorted({r['sfo_code'] for t, r in rows if t == 'zzzzsys_form'})
RIGHTS['rnt_api'] = {'rnt_category': V, 'rnt_equipment': V, 'rnt_customer': V, 'rnt_contract': A, 'rnt_contract_item': A}   # no handovers, no invoices, no delete
RIGHTS['rnt_manager'] = {c: F for c in ALL}


def yes(level, *on):
    return '1' if level in on else '0'


i = 0
for lv, m in RIGHTS.items():
    for c, x in m.items():
        i += 1
        add('zzzzsys_access_form', {'zzzzsys_access_form_id': f'rnt_af_{i:03d}', 'slf_zzzzsys_access_id': lv, 'slf_zzzzsys_form_id': fid(c), 'slf_add_button': yes(x, A, F), 'slf_new_button': yes(x, A, F),
            'slf_save_button': yes(x, W, A, F), 'slf_delete_button': yes(x, F), 'slf_clone_button': yes(x, A, F), 'slf_print_button': '1'})
i = 0
for p, lvs in {'approve': ['rnt_manager'], 'refuse': ['rnt_manager'], 'cancel': ['rnt_manager', 'rnt_counter'], 'invoice': ['rnt_manager', 'rnt_counter'], 'mail': ['rnt_manager', 'rnt_counter'], 'nightly': ['rnt_manager']}.items():
    for lv in lvs:
        i += 1
        add('zzzzsys_access_php', {'zzzzsys_access_php_id': f'rnt_ap_{i}', 'slp_zzzzsys_access_id': lv, 'slp_zzzzsys_php_id': 'rnt_proc_' + p})
i = 0
for rp, lvs in {'rnt_rpt_invoice': ['rnt_manager', 'rnt_counter', 'rnt_customer'], 'rnt_rpt_revenue': ['rnt_manager']}.items():
    for lv in lvs:
        i += 1
        add('zzzzsys_access_report', {'zzzzsys_access_report_id': f'rnt_ar_{i}', 'sre_zzzzsys_access_id': lv, 'sre_zzzzsys_report_id': rp})
for k, v in {'approve': 'Rental: may approve discounts over 10 %', 'invoice': 'Rental: may create and send invoices'}.items():
    add('zzzzsys_permission_item', {'zzzzsys_permission_item_id': 'rnt_pi_' + k, 'pme_description': v, 'pme_group': 'rnt', 'pme_ident': 'rnt_' + k})
for i, (u, p) in enumerate((('rnt_mona', 'approve'), ('rnt_mona', 'invoice'), ('rnt_carl', 'invoice')), 1):
    add('zzzzsys_user_permission', {'zzzzsys_user_permission_id': f'rnt_up_{i}', 'upe_zzzzsys_user_id': u, 'upe_ident': 'rnt_pi_' + p, 'upe_active': '1'})

# connections to other systems: installed switched off, their secrets are made on the server (NuSampleSet::addConnections)
WEBHOOKS = [{'name': 'Rental: handovers', 'forms': ['rnthandover'], 'events': ['insert'], 'url': 'https://example.com/rental-handover', 'fields': 'han_rnt_contract_id, han_type, han_condition, han_rnt_equipment_id'}]
API_CLIENTS = [{'name': 'Rental: web shop', 'scopes': ['records:read', 'records:write'], 'rate_limit': 60, 'user': {'zzzzsys_user_id': 'rnt_shop', 'sus_login_name': 'rnt_shop', 'sus_name': 'Rental web shop',
    'sus_zzzzsys_access_id': 'rnt_api', 'sus_language': 'English', 'sus_department': 'Rental'}}]
USER_FIELDS = [{'code': 'rnt_branch', 'label': 'Branch (rental sample)', 'type': 'select', 'options': 'North|North|South|South', 'hint': 'Sets the branch of new contracts; the warehouse sees only the contracts, machines and handovers of its branch.',
    'edit_by': 'admin', 'in_list': '1'}]
USERS = [{'zzzzsys_user_id': u, 'sus_zzzzsys_access_id': lv, 'sus_language': 'English', 'sus_name': fn + ' ' + ln, 'sus_first_name': fn, 'sus_last_name': ln, 'sus_code': (fn[0] + ln[:3]).upper(), 'sus_position': pos, 'sus_department': dep,
    'sus_team': team, 'sus_email': fn.lower() + '@example.com', 'sus_login_name': u, 'sus_change_password': '0', 'sus_accessibility_features': '0', **({'_fields': {'rnt_branch': br}} if br else {})}
    for u, lv, fn, ln, pos, dep, team, br in (('rnt_carl', 'rnt_counter', 'Carl', 'Meyer', 'Counter', 'Rental', 'Counter', 'North'), ('rnt_wanda', 'rnt_warehouse', 'Wanda', 'Olsen', 'Warehouse', 'Rental', 'Yard', 'North'),
        ('rnt_theo', 'rnt_technician', 'Theo', 'Baker', 'Mechanic', 'Workshop', 'Workshop', 'North'), ('rnt_mona', 'rnt_manager', 'Mona', 'Keller', 'Branch manager', 'Rental', 'Management', None),
        ('rnt_bella', 'rnt_customer', 'Bella', 'Hoffmann', 'Customer', 'Bauwerk Hoffmann', '', None), ('rnt_oscar', 'rnt_customer', 'Oscar', 'Rossi', 'Customer', 'Rossi Costruzioni', '', None))]

# field access, kept by the server: wh = withheld (not even in the page), prot = locked, never saved from the browser (the code of the forms sets these values)
RULES = [
    ('rnt_equipment', 'eqp_price', 'default', '', 'wh', 'Only the manager sees purchase prices'), ('rnt_equipment', 'eqp_price', 'access', 'rnt_manager', 'edit', None),
    ('rnt_equipment', 'eqp_status', 'default', '', 'prot', 'Set by handovers and work orders; the manager retires machines'), ('rnt_equipment', 'eqp_status', 'access', 'rnt_manager', 'edit', None),
    ('rnt_equipment', 'eqp_day_rate', 'access', 'rnt_technician', 'prot', 'The workshop keeps the service dates, not the prices'),
    ('rnt_contract', 'con_internal', 'access', 'rnt_customer', 'wh', 'Customers never see internal notes'),
    ('rnt_contract', 'con_internal', 'access', 'rnt_api', 'wh', 'The web shop never sees internal notes'), ('rnt_customer', 'cus_notes', 'access', 'rnt_api', 'wh', None),
    ('rnt_contract', 'con_discount', 'access', 'rnt_api', 'prot', 'The web shop gives no discount'), ('rnt_contract_item', 'cit_rate', 'access', 'rnt_api', 'prot', 'The web shop takes the day rate of the machine'),
    ('rnt_contract', 'con_status', 'default', '', 'prot', 'Set by After Save, handovers and the approval'),
    *[('rnt_contract', f, 'default', '', 'prot', 'Set by the approval') for f in ('con_approved_by', 'con_approved_at', 'con_approved_discount', 'con_approval_note')],
    ('rnt_workorder', 'wor_cost', 'access', 'rnt_counter', 'wh', 'Costs of the workshop: workshop and manager'),
    ('rnt_customer', 'cus_notes', 'access', 'rnt_warehouse', 'wh', None),
    *[('rnt_invoice', f, 'default', '', 'prot', 'Comes from the contract') for f in ('inv_rnt_customer_id', 'inv_rnt_contract_id', 'inv_net', 'inv_tax_rate', 'inv_tax', 'inv_total')],
    ('rnt_invoice', 'inv_due', 'access', 'rnt_counter', 'prot', 'Only the manager gives more time')]
for i, (form_code, object_name, st, sj, mode, note) in enumerate(RULES, 1):
    add('zzzzsys_nunext_object_access', {'zzzzsys_nunext_object_access_id': f'rnt_fa_{i:03d}', 'noa_object_id': OID[form_code, object_name], 'noa_form_id': fid(form_code), 'noa_subject_type': st, 'noa_subject': sj, 'noa_mode': mode, 'noa_note': note, 'updated_by': 'sample'})

# ------------------------------------------------------------------ start pages

def tile(label, hint, icon, kind, target, record='', color='', newtab=False):
    return {'label': label, 'hint': hint, 'icon': icon, 'color': color, 'kind': kind, 'target': target, 'record': record, 'run': 'window', 'newtab': newtab}


def homepage(level, name, groups, tabs=(), style='cards', fav=(), size='large'):
    custom, gs = {}, []
    for g in groups:
        keys = []
        for one in g[1]:
            key = 'c_' + re.sub(r'[^a-z]', '', one['label'].lower())[:20]
            custom[key] = one
            keys.append(key)
        gs.append({'id': 'g_' + re.sub(r'[^a-z]', '', g[0].lower()), 'title': g[0], 'tab': g[2] if len(g) > 2 else '', 'tiles': keys})
    add('zzzzsys_nunext_list_view', {'zzzzsys_nunext_list_view_id': 'rnt_uh_' + level[4:], 'list_key': 'home_user', 'scope': 'shared', 'owner': '', 'name': name, 'access_ids': js([level]), 'sort_order': 60, 'updated_by': 'sample',
        'definition': js({'v': 2, 'display': 'tabs' if tabs else 'groups', 'size': size, 'tabs': [{'id': a, 'title': b} for a, b in tabs], 'groups': gs, 'hidden': [], 'custom': custom, 'fav': list(fav),
            'view': {'style': style, 'listCols': '2', 'listWidth': 'readable', 'desc': 'inline', 'lines': 2, 'delay': 300, 'nav': 'tabs' if tabs else 'groups', 'density': 'comfortable', 'icon': 'soft', 'groupColors': False,
                'favStrip': bool(fav), 'recentStrip': False, 'badges': True, 'actions': True, 'tabStyle': {}, 'sizes': {}}})})


C = '#b45309'
BOARD = tile('Availability board', 'Which machine is free when', 'bi-calendar3-range', 'form', 'rntboard')
TOUR = tile('Guided tour', 'Two minutes through your pages', 'bi-signpost-split', 'url', 'index.php?p=form&f=rnthome&tour=1')
homepage('rnt_counter', 'Rental: counter', [
    ('Today', [tile('New contract', 'Customer, days, machines – the price follows', 'bi-plus-circle', 'form', 'rntcontract', '-1', C), tile('Contracts', 'List and calendar', 'bi-calendar-check', 'form', 'rntcontract'), BOARD,
        tile('Hand over or take back', 'When the warehouse is busy', 'bi-phone', 'form', 'rnthandover', '-1')]),
    ('More', [tile('Customers', '', 'bi-people', 'form', 'rntcustomer'), tile('Equipment', 'What is free, what is out', 'bi-truck-front', 'form', 'rntequipment'), tile('Invoices', '', 'bi-receipt', 'form', 'rntinvoice'), TOUR])])
homepage('rnt_warehouse', 'Rental: warehouse', [('Yard', [tile('Hand over or take back', 'Checklist, photos, damage', 'bi-phone', 'form', 'rnthandover', '-1', C), tile('Contracts', 'What goes out, what comes back', 'bi-calendar-check', 'form', 'rntcontract'),
    tile('Equipment', '', 'bi-truck-front', 'form', 'rntequipment'), BOARD, tile('Handovers', 'Everything that was handed over', 'bi-clipboard-check', 'form', 'rnthandover'), TOUR])])
homepage('rnt_technician', 'Rental: workshop', [('Workshop', [tile('Work orders', 'List and calendar', 'bi-wrench', 'form', 'rntworkorder', '', C), tile('New work order', '', 'bi-plus-circle', 'form', 'rntworkorder', '-1'),
    tile('Equipment', 'Service dates and documents', 'bi-truck-front', 'form', 'rntequipment'), tile('Notifications', 'Damage reports arrive here', 'bi-bell', 'page', 'notifications'), TOUR])], style='list', size='list2')
homepage('rnt_manager', 'Rental: manager', [
    ('Business', [tile('Contracts', 'List and calendar', 'bi-calendar-check', 'form', 'rntcontract', '', C), BOARD, tile('Invoices', 'By status, with pivots', 'bi-receipt', 'form', 'rntinvoice'), tile('Customers', '', 'bi-people', 'form', 'rntcustomer'),
        tile('Revenue by category', 'Report (PDF)', 'bi-file-earmark-richtext', 'report', 'rnt_rpt_revenue', '', '', True), TOUR], 't_business'),
    ('Machines', [tile('Equipment', '', 'bi-truck-front', 'form', 'rntequipment'), tile('Work orders', '', 'bi-wrench', 'form', 'rntworkorder'), tile('Categories', 'Service intervals', 'bi-tags', 'form', 'rntcategory')], 't_machines'),
    ('Jobs', [tile('Nightly job now', 'Work orders for due services, overdue invoices', 'bi-moon-stars', 'procedure', 'rnt_proc_nightly')], 't_machines')],
    tabs=(('t_business', 'Business'), ('t_machines', 'Machines')))
homepage('rnt_customer', 'Rental: customer pages', [('My rentals', [tile('My contracts', 'What you rented and until when', 'bi-calendar-check', 'form', 'rntcontract', '', C), tile('My invoices', 'With the PDF', 'bi-receipt', 'form', 'rntinvoice'), TOUR])])

# ------------------------------------------------------------------ dashboards: one per role, named like its access level

def dash(code, title, desc, rng, widgets, sort):
    did = 'rnt_dash_' + code[4:]
    add('zzzzsys_nunext_dashboard', {'zzzzsys_nunext_dashboard_id': did, 'code': code, 'title': title, 'description': desc, 'on_home': '1', 'access': js([code]), 'date_range': rng, 'sort_order': sort, 'updated_by': 'sample'})
    for no, (typ, heading, query, options) in enumerate(widgets, 1):
        add('zzzzsys_nunext_widget', {'zzzzsys_nunext_widget_id': f'{did}_w{no}', 'dashboard_id': did, 'sort_order': no * 10, 'type': typ, 'title': heading, 'source': 'sql', 'query': query, 'options': js(options)})


TOD = 'CURRENT_DATE'


def LK(f, **more):
    return {'link_type': 'form', 'link': f, **more}


BR = "('#ACCESS_LEVEL_CODE#' <> 'rnt_warehouse' OR '#USER_RNT_BRANCH#' NOT IN ('North', 'South') OR c.con_branch = '#USER_RNT_BRANCH#')"
CONROW = ("SELECT c.rnt_contract_id AS nu_record_id, c.con_number AS Contract, k.cus_name AS Customer, c.con_start AS Starts, c.con_end AS Ends, (SELECT COUNT(*) FROM rnt_contract_item WHERE cit_rnt_contract_id = c.rnt_contract_id) AS Machines"
          ' FROM rnt_contract c JOIN rnt_customer k ON k.rnt_customer_id = c.con_rnt_customer_id WHERE ')
OUT = ('table', 'Going out', CONROW + f"c.con_status = 'reserved' AND c.con_start <= {TOD} AND {BR} ORDER BY c.con_start, c.con_number", LK('rntcontract', width=6, rows=8))
BACK = ('table', 'Coming back', CONROW + f"c.con_status = 'out' AND c.con_end <= {TOD} AND {BR} ORDER BY c.con_end, c.con_number", LK('rntcontract', width=6, rows=8))


def COUNT(w, what):
    return f"SELECT COUNT(*), NULL, '{what}' FROM rnt_contract c WHERE {w} AND {BR}"  # skipcq: BAN-B608 – fixed text of the sample, written to a file and never run here


CAL = ('calendar', 'Contracts', "SELECT c.rnt_contract_id AS nu_record_id, c.con_start AS start, c.con_end AS " + '"end"' + ", CONCAT(c.con_number, ' ', k.cus_name) AS title, " + case('c.con_status', ST_CON) + ' AS "group", '  # skipcq: BAN-B608 – fixed text of the sample, written to a file and never run here
       "CASE c.con_status WHEN 'out' THEN '#c2410c' WHEN 'reserved' THEN '#2563eb' ELSE '#a16207' END AS color, 1 AS allday"
       " FROM rnt_contract c JOIN rnt_customer k ON k.rnt_customer_id = c.con_rnt_customer_id WHERE c.con_status IN ('approval', 'reserved', 'out')", LK('rntcontract', width=12, height=0, cache=60))
dash('rnt_counter', 'Counter', 'Rental sample: the day at the counter', '30d', [
    ('kpi', 'Going out today', COUNT(f"c.con_status = 'reserved' AND c.con_start <= {TOD}", 'reserved, starting today'), LK('rntcontract', width=3)),
    ('kpi', 'Coming back today', COUNT(f"c.con_status = 'out' AND c.con_end = {TOD}", 'last day of the rental'), LK('rntcontract', width=3)),
    ('kpi', 'Not back in time', COUNT(f"c.con_status = 'out' AND c.con_end < {TOD}", 'call the customer'), LK('rntcontract', width=3, low=1, high=3, higher_better=False)),
    ('kpi', 'Free machines', "SELECT COUNT(*), NULL, 'available now' FROM rnt_equipment WHERE eqp_status = 'available'", LK('rntequipment', width=3)), OUT, BACK, CAL], 31)
dash('rnt_warehouse', 'Yard', 'Rental sample: what goes out and comes back today', '30d', [OUT, BACK,
    ('table', 'Tomorrow and the days after', CONROW + f"c.con_status = 'reserved' AND c.con_start > {TOD} AND {BR} ORDER BY c.con_start, c.con_number", LK('rntcontract', width=12, rows=6))], 32)
dash('rnt_technician', 'Workshop', 'Rental sample: work orders and services', '90d', [
    ('kpi', 'Open', "SELECT COUNT(*), NULL, 'not taken yet' FROM rnt_workorder WHERE wor_status = 'open'", LK('rntworkorder', width=3)),
    ('kpi', 'I am working on', "SELECT COUNT(*) FROM rnt_workorder WHERE wor_status = 'progress' AND wor_technician_id = '#USER_ID#'", LK('rntworkorder', width=3)),
    ('kpi', 'Overdue', f"SELECT COUNT(*) FROM rnt_workorder WHERE wor_status <> 'done' AND wor_due < {TOD}", LK('rntworkorder', width=3, low=1, high=3, higher_better=False)),  # skipcq: BAN-B608 – fixed text of the sample, written to a file and never run here
    ('kpi', 'Machines in service', "SELECT COUNT(*) FROM rnt_equipment WHERE eqp_status = 'service'", LK('rntequipment', width=3)),
    ('table', 'Next work orders', "SELECT w.rnt_workorder_id AS nu_record_id, w.wor_due AS Due, CONCAT(e.eqp_number, ' ', e.eqp_name) AS Machine, w.wor_title AS Work, " + case('w.wor_priority', PRIO) + " AS Priority FROM rnt_workorder w"  # skipcq: BAN-B608 – fixed text of the sample, written to a file and never run here
        " JOIN rnt_equipment e ON e.rnt_equipment_id = w.wor_rnt_equipment_id WHERE w.wor_status <> 'done' ORDER BY w.wor_due", LK('rntworkorder', width=7, rows=8)),
    ('chart', 'Cost of the last months by type', "SELECT " + case('wor_type', TYPE_WOR) + " AS Type, SUM(wor_cost) AS Cost FROM rnt_workorder WHERE wor_status = 'done' AND wor_due BETWEEN '#DATE_FROM#' AND '#DATE_TO#' GROUP BY wor_type ORDER BY 2 DESC",  # skipcq: BAN-B608 – fixed text of the sample, written to a file and never run here
        {'width': 5, 'chart': 'donut', 'height': 260})], 33)
MON = 'SUBSTRING(CAST(inv_date AS CHAR(10)), 1, 7)'
dash('rnt_manager', 'Rental business', 'Rental sample: revenue, utilisation and what needs a decision', 'all', [
    ('kpi', 'Revenue (net)', "SELECT SUM(inv_net), NULL, 'invoiced in the period' FROM rnt_invoice WHERE inv_date BETWEEN '#DATE_FROM#' AND '#DATE_TO#'", LK('rntinvoice', width=3, decimals=0)),
    ('kpi', 'Out now', "SELECT 100.0 * SUM(CASE WHEN eqp_status = 'rented' THEN 1 ELSE 0 END) / COUNT(*), NULL, 'of all machines' FROM rnt_equipment WHERE eqp_status <> 'retired'", LK('rntequipment', width=3, decimals=0, suffix=' %', low=20, high=45)),
    ('kpi', 'Overdue invoices', "SELECT SUM(inv_total), NULL, 'past the due date' FROM rnt_invoice WHERE inv_status = 'overdue'", LK('rntinvoice', width=3, decimals=0)),
    ('kpi', 'Waiting for approval', "SELECT COUNT(*), NULL, 'discounts over 10 %' FROM rnt_contract WHERE con_status = 'approval'", LK('rntcontract', width=3, low=1, high=5, higher_better=False)),
    ('chart', 'Revenue per month', f"SELECT {MON} AS Month, SUM(inv_net) AS Revenue FROM rnt_invoice WHERE inv_date BETWEEN '#DATE_FROM#' AND '#DATE_TO#' GROUP BY {MON} ORDER BY 1", {'width': 8, 'chart': 'bar', 'height': 280}),  # skipcq: BAN-B608 – fixed text of the sample, written to a file and never run here
    ('chart', 'Machines now', "SELECT " + case('eqp_status', ST_EQ) + " AS Status, COUNT(*) AS Machines FROM rnt_equipment GROUP BY eqp_status ORDER BY 2 DESC", {'width': 4, 'chart': 'donut', 'height': 280}),  # skipcq: BAN-B608 – fixed text of the sample, written to a file and never run here
    ('chart', 'Rental days by category', "SELECT g.cat_name AS Category, SUM(c.con_days) AS Days FROM rnt_contract_item i JOIN rnt_contract c ON c.rnt_contract_id = i.cit_rnt_contract_id JOIN rnt_equipment e ON e.rnt_equipment_id = i.cit_rnt_equipment_id"
        " JOIN rnt_category g ON g.rnt_category_id = e.eqp_rnt_category_id WHERE c.con_status <> 'cancelled' AND c.con_start BETWEEN '#DATE_FROM#' AND '#DATE_TO#' GROUP BY g.cat_name ORDER BY 2 DESC", {'width': 6, 'chart': 'barh', 'height': 300}),
    ('table', 'Waiting for your approval', "SELECT c.rnt_contract_id AS nu_record_id, c.con_number AS Contract, k.cus_name AS Customer, c.con_discount AS Discount, c.con_total AS Total FROM rnt_contract c JOIN rnt_customer k ON k.rnt_customer_id = c.con_rnt_customer_id"
        " WHERE c.con_status = 'approval' ORDER BY c.con_start", LK('rntcontract', width=6, rows=6))], 34)
dash('rnt_customer', 'My rentals', 'Rental sample: start page of customers – only their own contracts and invoices', '90d', [
    ('table', 'Rented and reserved', CONROW + "k.cus_user_id = '#USER_ID#' AND c.con_status IN ('approval', 'reserved', 'out') ORDER BY c.con_start", LK('rntcontract', width=7, rows=8)),
    ('table', 'Open invoices', "SELECT i.rnt_invoice_id AS nu_record_id, i.inv_number AS Invoice, i.inv_due AS Due, i.inv_total AS Total FROM rnt_invoice i JOIN rnt_customer k ON k.rnt_customer_id = i.inv_rnt_customer_id"
        " WHERE k.cus_user_id = '#USER_ID#' AND i.inv_status <> 'paid' ORDER BY i.inv_due", LK('rntinvoice', width=5, rows=8))], 35)

# ------------------------------------------------------------------ pivots of the invoices list (columns 1 status, 2 customer, 3 date, 5 net)
for i, (nm, d1) in enumerate((('Revenue by month and status', {'spec': {'rows': [{'c': 3, 'g': 'month'}], 'cols': [{'c': 1, 'g': ''}], 'vals': [{'c': 5, 'fn': 'sum'}], 'flt': []}, 'view': {}}),
        ('Best customers', {'spec': {'rows': [{'c': 2, 'g': ''}], 'cols': [], 'vals': [{'c': 5, 'fn': 'sum'}, {'c': -1, 'fn': 'count'}], 'flt': []}, 'view': {'sort': 'desc'}})), 1):
    add('zzzzsys_nunext_list_view', {'zzzzsys_nunext_list_view_id': f'rnt_pv_{i}', 'list_key': 'pivot:rntinvoice', 'scope': 'shared', 'owner': '', 'name': nm, 'access_ids': '[]', 'definition': js(d1), 'sort_order': i * 10, 'updated_by': 'sample'})

# ------------------------------------------------------------------ queries and reports
add('zzzzsys_select', {'zzzzsys_select_id': 'rnt_sql_invoice', 'sse_code': 'rnt_invoice', 'sse_description': 'Rental: one invoice with its lines (#RNT_INVOICE#)', 'sse_edit': '1', 'sse_json': '{"tables":[],"joins":{}}', 'sse_sql': """SELECT i.inv_number, i.inv_date, i.inv_due, i.inv_net, i.inv_tax_rate, i.inv_tax, i.inv_total, k.cus_name, k.cus_contact, k.cus_street, k.cus_city,
       c.con_number, c.con_site, l.iit_order, l.iit_text, l.iit_days, l.iit_rate, l.iit_amount
FROM rnt_invoice i
JOIN rnt_customer k ON k.rnt_customer_id = i.inv_rnt_customer_id
JOIN rnt_contract c ON c.rnt_contract_id = i.inv_rnt_contract_id
JOIN rnt_invoice_item l ON l.iit_rnt_invoice_id = i.rnt_invoice_id
WHERE i.rnt_invoice_id = '#RNT_INVOICE#'
  AND ('#ACCESS_LEVEL_CODE#' <> 'rnt_customer' OR k.cus_user_id = '#USER_ID#')
ORDER BY l.iit_order"""})
add('zzzzsys_select', {'zzzzsys_select_id': 'rnt_sql_revenue', 'sse_code': 'rnt_revenue', 'sse_description': 'Rental: machines with rental days and revenue', 'sse_edit': '1', 'sse_json': '{"tables":[],"joins":{}}', 'sse_sql': """SELECT g.cat_name, e.eqp_number, e.eqp_name, COUNT(*) AS rentals, SUM(c.con_days) AS days, SUM(i.cit_amount * (1 - c.con_discount / 100)) AS revenue
FROM rnt_contract_item i
JOIN rnt_contract c ON c.rnt_contract_id = i.cit_rnt_contract_id
JOIN rnt_equipment e ON e.rnt_equipment_id = i.cit_rnt_equipment_id
JOIN rnt_category g ON g.rnt_category_id = e.eqp_rnt_category_id
WHERE c.con_status IN ('out', 'returned')
GROUP BY g.cat_name, e.eqp_number, e.eqp_name
ORDER BY g.cat_name, e.eqp_number"""})
ron = [0]


def ro(typ, field, left, top, w, **more):
    ron[0] += 1
    return {'id': f'rnt_o{ron[0]}', 'name': f'rnt_o{ron[0]}', 'objectType': typ, 'fieldName': field, 'left': left, 'top': top, 'width': w, 'height': 20, 'backgroundColor': '#FFFFFF', 'borderColor': '#000000', 'borderWidth': '0',
        'fontColor': '#000000', 'fontFamily': 'Helvetica', 'fontSize': '10', 'fontWeight': '', 'format': '', 'textAlign': 'left', 'minRows': 0, 'maxRows': 0, 'zIndex': 1, **more}


def layout(detail, rh, rf, ph, groups=(), rhh=80, rfh=40):
    def s(label, h, objects=()):
        return {'id': '', 'top': 0, 'height': h, 'label': label, 'page_break': 0, 'margins': 0, 'color': '#FFFFFF', 'objects': list(objects)}

    g = [('Detail', [s('Detail', 22, detail)]), ('Report', [s('Report Header', rhh, rh), s('Report Footer', rfh, rf)]),
         ('Page', [s('Page Header', 40, ph), s('Page Footer', 40, [ro('label', 'Page #page# of #pages#', 60, 10, 720, textAlign='right', fontSize='8', fontColor='#666666')])])]
    g += [(f, [s(f + ' Header', 28, a), s(f + ' Footer', 30, b)]) for f, a, b in groups]
    while len(g) < 8:
        g.append(('', [s(' Header', 0), s(' Footer', 0)]))
    return js({'top': 30, 'left': 30, 'bottom': 260, 'right': 30, 'width': 210, 'height': 297, 'paper': 'A4', 'orientation': 'P', 'ishtml': 'N', 'groups': [{'sortField': a, 'sortBy': 'a', 'sections': b} for a, b in g]})


RT, B, G = {'textAlign': 'right'}, {'fontWeight': 'b'}, {'fontColor': '#666666'}
M = {'format': "N|1,000.00", **RT}


def line(top):
    return ro('label', 'KEEP EXACT HEIGHT', 60, top, 720, height=2, backgroundColor='#b45309')


add('zzzzsys_report', {'zzzzsys_report_id': 'rnt_rpt_invoice', 'sre_code': 'rnt_invoice', 'sre_description': 'Rental: invoice', 'sre_group': 'rnt', 'sre_zzzzsys_php_id': 'SQL:rnt_sql_invoice', 'sre_layout': layout(
    [ro('field', 'iit_text', 60, 2, 380), ro('field', 'iit_days', 450, 2, 70, **RT), ro('field', 'iit_rate', 530, 2, 110, **M), ro('field', 'iit_amount', 650, 2, 130, **M)],
    [ro('label', 'Equipment rental', 60, 10, 400, height=30, fontSize='16', fontColor='#b45309', **B), ro('label', 'Yard Road 1 · Northfield', 60, 38, 400, **G),
     ro('field', 'cus_name', 60, 90, 360, **B), ro('field', 'cus_contact', 60, 110, 360), ro('field', 'cus_street', 60, 130, 360), ro('field', 'cus_city', 60, 150, 360),
     ro('label', 'Invoice', 500, 90, 120, fontSize='14', **B), ro('field', 'inv_number', 630, 90, 150, fontSize='14', **B, **RT), ro('label', 'Date', 500, 118, 120), ro('field', 'inv_date', 630, 118, 150, format=DT, **RT),
     ro('label', 'Due', 500, 138, 120), ro('field', 'inv_due', 630, 138, 150, format=DT, **RT), ro('label', 'Contract', 500, 158, 120), ro('field', 'con_number', 630, 158, 150, **RT),
     ro('label', 'Text', 60, 210, 380, **B), ro('label', 'Days', 450, 210, 70, **B, **RT), ro('label', 'Day rate', 530, 210, 110, **B, **RT), ro('label', 'Amount', 650, 210, 130, **B, **RT), line(232)],
    [line(6), ro('label', 'Net', 450, 16, 190), ro('field', 'inv_net', 650, 16, 130, **M), ro('label', 'Tax', 450, 36, 190), ro('field', 'inv_tax', 650, 36, 130, **M), ro('label', 'Total', 450, 60, 190, fontSize='12', **B), ro('field', 'inv_total', 650, 60, 130, fontSize='12', **B, **M),
     ro('label', 'Thank you for renting from us. This is a sample – no payment is expected.', 60, 110, 720, **G)], [], rhh=240, rfh=140)})
add('zzzzsys_report', {'zzzzsys_report_id': 'rnt_rpt_revenue', 'sre_code': 'rnt_revenue', 'sre_description': 'Rental: revenue by category and machine', 'sre_group': 'rnt', 'sre_zzzzsys_php_id': 'SQL:rnt_sql_revenue', 'sre_layout': layout(
    [ro('field', 'eqp_number', 60, 2, 70), ro('field', 'eqp_name', 140, 2, 300), ro('field', 'rentals', 450, 2, 80, **RT), ro('field', 'days', 540, 2, 80, **RT), ro('field', 'revenue', 640, 2, 140, **M)],
    [ro('label', 'Revenue by category and machine', 60, 14, 700, height=36, fontSize='18', **B), ro('label', 'Printed #nu_date# by #USER_NAME#', 60, 50, 600, **G)],
    [line(4), ro('label', 'All machines', 60, 10, 300, **B), ro('field', 'SUM(rentals)', 450, 10, 80, **B, **RT), ro('field', 'SUM(days)', 540, 10, 80, **B, **RT), ro('field', 'SUM(revenue)', 640, 10, 140, **B, **M)],
    [ro('label', 'Machine', 60, 10, 300, **B), ro('label', 'Rentals', 450, 10, 80, **B, **RT), ro('label', 'Days', 540, 10, 80, **B, **RT), ro('label', 'Revenue', 640, 10, 140, **B, **RT), line(32)],
    [('cat_name', [ro('field', 'cat_name', 60, 6, 720, backgroundColor='#FEF3C7', **B)], [ro('field', 'SUM(days)', 540, 4, 80, fontColor='#b45309', **RT), ro('field', 'SUM(revenue)', 640, 4, 140, fontColor='#b45309', **M)])])})

# ------------------------------------------------------------------ saved data export
add('zzzzsys_nunext_export', {'zzzzsys_nunext_export_id': 'rnt_exp_month', 'code': 'rnt_bookkeeping', 'name': 'Rental: bookkeeping', 'description': 'Rental sample: invoices from a date on and the customers, two sheets of one Excel file.', 'format': 'xlsx',
    'filename': 'rental_bookkeeping', 'options': js({'csv': {'sep': 'semicolon', 'eol': 'crlf', 'bom': True, 'head': True, 'null': '', 'date': 'Y-m-d', 'datetime': 'Y-m-d H:i:s', 'decimal': '.', 'protect': True, 'bool': '1/0'}}), 'runs': 0,
    'datasets': js([{'name': 'Invoices', 'source': 'sql', 'table': '', 'columns': [], 'where': {'m': 'all', 'c': []}, 'sort': [], 'select': '', 'reimport': False,
        'sql': "SELECT i.inv_number AS Invoice, i.inv_date AS Date, k.cus_name AS Customer, i.inv_net AS Net, i.inv_tax AS Tax, i.inv_total AS Total, i.inv_status AS Status FROM rnt_invoice i JOIN rnt_customer k ON k.rnt_customer_id = i.inv_rnt_customer_id WHERE i.inv_date >= #from_date# ORDER BY i.inv_number"},
        {'name': 'Customers', 'source': 'table', 'table': 'rnt_customer', 'columns': [{'col': c, 'head': h, 'fmt': ''} for c, h in (('cus_number', 'Number'), ('cus_name', 'Name'), ('cus_contact', 'Contact'), ('cus_email', 'E-mail'), ('cus_street', 'Street'), ('cus_city', 'City'))],
        'where': {'m': 'all', 'c': [['cus_active', 'true', '', '']]}, 'sort': [['cus_name', 'asc']], 'sql': '', 'select': '', 'reimport': False}]), 'created_by': 'sample', 'created_at': d(-60) + ' 09:00:00', 'updated_by': 'sample', 'updated_at': d(-60) + ' 09:00:00'})

# ------------------------------------------------------------------ help pages for users

def page(n, code, title, kw, body, sort):
    add('zzzzsys_nunext_help', {'zzzzsys_nunext_help_id': f'rnt_help_{n:03d}', 'code': code, 'lang': '', 'title': title, 'body': body, 'format': 'html', 'sort_order': sort, 'keywords': kw, 'active': '1', 'created_at': d(-60) + ' 10:00:00',
        'updated_at': d(-60) + ' 10:00:00', 'updated_by': 'sample'})


page(1, 'rnt_help', 'Equipment rental', 'help, start, rental', '''<p>Machines are reserved with a <strong>contract</strong>, handed over, taken back, checked and invoiced.</p>
[[level: rnt_customer]]
<h2>Your pages</h2>
<ul><li><strong>My contracts</strong> shows what you rented and until when.</li><li><strong>My invoices</strong> shows every invoice; the PDF symbol opens it.</li></ul>
<p>A question about a machine? Call the counter – the number of the contract helps.</p>
[[else]]
<h2>The way of a contract</h2>
<ol><li>The counter writes the contract: <a href="#help=rnt_help_contract">Contracts</a>.</li><li>The warehouse hands the machines over and takes them back: <a href="#help=rnt_help_handover">Handover and return</a>.</li>
<li>Something broken? The workshop gets a work order: <a href="#help=rnt_help_service">Service and repairs</a>.</li><li>After the return the counter creates the <a href="#help=rnt_help_invoice">invoice</a>.</li></ol>
[[/level]]''', 0)
page(2, 'rnt_help_contract', 'Contracts', 'contract, reservation, discount, approval, calendar', '''<p>A contract reserves machines for a customer and a period. Customer, period, status and total stay above the tabs.</p>
<h2>A new contract</h2>
<ol><li>Choose the customer – the standing discount is filled in.</li><li>Enter <em>From</em> and <em>To</em>; both days count.</li><li>Add the machines. The price follows while you type.</li></ol>
<p>If a machine is already booked on one of these days, saving names the other contract.</p>
<h2>Discount</h2>
<p>Up to 10 % is yours to give. More waits for the manager: the contract shows <em>Waiting for approval</em>, and you get the answer in the bell. A lower day rate counts as a discount too. When it is refused, the contract gets list prices and 10 %.</p>
<h2>Moving a reservation</h2>
<p>Open the list, press <em>Calendar</em> and drag the contract to other days. Contracts that are out keep their dates.</p>''', 10)
page(3, 'rnt_help_handover', 'Handover and return', 'handover, return, damage, photo, phone', '''<p>Made for the phone: open the contract, tab <em>Handovers</em>, and press <em>Hand over</em> or <em>Take back</em>.</p>
<ol><li>Go through the checklist with the customer.</li><li>Is something broken? Set the condition to <em>Damaged</em>, choose the machine, describe the damage and take a photo.</li><li>Save. The contract and its machines get their new status.</li></ol>
<p>A damaged machine goes to the workshop by itself: a work order is created and the workshop is notified.</p>''', 20)
page(4, 'rnt_help_service', 'Service and repairs', 'service, repair, workshop, work order, category', '''<p>Every category has a service interval in days. A work order is created a week before a machine is due, and after a damage report.</p>
<ol><li><em>I take it</em> puts the order on your name; the machine is <em>In service</em>.</li><li>Write down the result, the hours and the cost.</li><li>Set the status to <em>Done</em>. The machine is available again, and after a service the next date is set.</li></ol>''', 30)
page(5, 'rnt_help_invoice', 'Invoices', 'invoice, pdf, overdue, paid', '''<p>A returned contract gets its invoice with the button <em>Create invoice</em> on the tab <em>Invoices</em>.</p>
<ul><li>The list is grouped by status, with a subtotal per group.</li><li>The PDF symbol in the list opens the invoice.</li><li>When the money arrives, set the status to <em>Paid</em> and enter the date.</li></ul>''', 40)

page(6, 'rnt_help_connect', 'Board and connections', 'board, free, webhook, api, web shop, tour', '''<h2>The availability board</h2>
<ul><li>One row per machine, the days across. A bar is a contract; a click opens it.</li><li>Drag over free days – on the phone tap the first and the last day – and press <em>New contract</em>. Days and machine are filled in.</li>
<li><em>Who is free?</em> shows only the machines that are free in the whole period.</li><li>A red bar is not back in time. A striped bar is in the workshop.</li></ul>
[[level: rnt_manager]]
<h2>Connections to other systems</h2>
<p>Two examples are prepared and <strong>switched off</strong>. The administrator switches them on.</p>
<ul><li><strong>Webhook</strong> <em>Rental: handovers</em>: every handover and return is reported to another system, for example the one of a customer.</li>
<li><strong>REST API</strong> <em>Rental: web shop</em>: a web shop reads the machines and writes contracts. It gives no discount, sees no internal notes, and a double booking is refused as on the form.</li></ul>
[[/level]]''', 50)

# ------------------------------------------------------------------ project
P = {'created_by': 'sample', 'updated_by': 'sample'}
add('zzzzsys_nunext_project', {'zzzzsys_nunext_project_id': 'rnt_prj_001', 'code': 'rnt_system', 'name': 'Equipment rental', 'status': 'active', 'created_at': d(-90) + ' 09:00:00', 'updated_at': d(-30) + ' 09:00:00',
    'description': 'The equipment rental sample: contracts with calendar and approval, handover on the phone, workshop, invoices, five roles.\nOpen "Parts" for everything it is made of.', **P})
items = [('form', r['zzzzsys_form_id']) for t, r in rows if t == 'zzzzsys_form'] + [('procedure', r['zzzzsys_php_id']) for t, r in rows if t == 'zzzzsys_php' and r['sph_system'] == '0']
for k, tb in (('report', 'zzzzsys_report'), ('select', 'zzzzsys_select'), ('emailtemplate', 'zzzzsys_email_template'), ('permission', 'zzzzsys_permission_item'), ('accesslevel', 'zzzzsys_access'), ('helppage', 'zzzzsys_nunext_help'), ('dataexport', 'zzzzsys_nunext_export')):
    items += [(k, r[tb + '_id']) for t, r in rows if t == tb]
items += [('table', t) for t in TABLES]
for i, (k, ref) in enumerate(items, 1):
    add('zzzzsys_nunext_project_item', {'zzzzsys_nunext_project_item_id': f'rnt_pit_{i:03d}', 'project_id': 'rnt_prj_001', 'kind': k, 'ref': ref, 'added_at': d(-90) + ' 09:00:00', 'added_by': 'sample'})
for i, (t, b, pin) in enumerate((('How it fits together', '''- **Contracts** are the centre. *Before Save* refuses double bookings, *After Save* works out the prices and the status – whatever the browser showed.
- **Approval**: *After Save* sends a notification with buttons (`nuNextNotify`, `ref`, `actions`); the answer runs `rnt_approve` or `rnt_refuse`.
- **Handovers** change the contract and the machines once (`han_booked`) and create a work order for a damaged machine.
- **`rnt_nightly`** creates work orders for due services and marks overdue invoices: `php nucron.php run rnt_nightly`.
- **Branch** is a custom user field (`#USER_RNT_BRANCH#`): the warehouse sees only its branch.''', '1'),
        ('Board, tour and connections', '''- **Availability board**: page form `rnt_board`, code in `apps/rnt_board/`. Its data comes from `?action=data`; rights are checked on every request.
- **Guided tour**: `nuNextTour()` in the code of `rnt_home`, one list of steps per role.
- **Webhook** and **API client**: see the pages *Webhooks* and *API clients*. The client acts as the user `rnt_shop` with the access level `rnt_api`; field access decides what it may write.''', '0'),
        ('What is switched off', 'The webhook and the API client are installed switched off; their secrets are not known to anybody. The sample sends no e-mails: `rnt_mail_invoice` shows the text only (`$send = false`). The nightly job runs only when you put it into the server\'s cron or press the manager\'s tile.', '0')), 1):
    add('zzzzsys_nunext_project_note', {'zzzzsys_nunext_project_note_id': f'rnt_pnt_{i:03d}', 'project_id': 'rnt_prj_001', 'title': t, 'body': b, 'pinned': pin, 'created_at': d(-80) + ' 09:00:00', 'updated_at': d(-80) + ' 09:00:00', **P})
for i, (t, b, st, who, due, it) in enumerate((('Own logo on the invoice', 'Put the company logo into the report.', 'open', 'rnt_mona', 10, 'report|rnt_rpt_invoice'), ('Check the service intervals', 'Are 90 days right for the lifting platforms?', 'open', 'rnt_theo', 5, 'form|rntcategory'),
        ('Texts of the help pages', 'Read by the counter, small corrections.', 'done', 'rnt_carl', -12, 'helppage|rnt_help_002')), 1):
    add('zzzzsys_nunext_project_task', {'zzzzsys_nunext_project_task_id': f'rnt_ptk_{i:03d}', 'project_id': 'rnt_prj_001', 'title': t, 'body': b, 'status': st, 'assignee': who, 'due': d(due) + ' 00:00:00', 'item': it, 'created_at': d(-40) + ' 09:00:00',
        'updated_at': d(-40) + ' 09:00:00', **({'done_at': d(-13) + ' 16:00:00', 'done_by': 'sample'} if st == 'done' else {}), **P})
