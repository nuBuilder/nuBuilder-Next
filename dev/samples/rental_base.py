"""Part of rental.py: dates, rows, tables and the helpers that describe forms and their objects."""
import base64
import datetime as dt
import json
import os


HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(os.path.dirname(HERE))
VERSION = 3
CHANGES = {'1': 'First version: equipment, contracts with calendar and approval, handover and return on the phone, work orders, invoices, '
                'five roles with their own start pages and dashboards, help pages and a project.',
           '2': 'Availability board (custom page rnt_board: one row per machine, free days at a glance, reserve by dragging), a webhook for handovers, a REST API client '
                'for a web shop (both switched off), and a guided tour for every role.',
           '3': 'The tile "Guided tour" also starts the tour where code of the application changes the address of the page.'}
TODAY = dt.date(2027, 1, 1)              # the sample's dates are moved by the days between this date and the day it is installed
rows: list[list] = []                  # [table, {column: value}]


def d(days):
    return (TODAY + dt.timedelta(days=days)).isoformat()


def add(table, row):
    rows.append([table, {k: v for k, v in row.items() if v is not None}])


def js(x):
    return json.dumps(x, ensure_ascii=False, separators=(',', ':'))


def picture(name):
    with open(os.path.join(HERE, 'rental_img', name + '.webp'), 'rb') as fh:
        raw = fh.read()
    url = 'data:image/webp;base64,' + base64.b64encode(raw).decode()
    return json.dumps({'file': base64.b64encode(url.encode()).decode(), 'name': name + '.webp', 'size': len(raw), 'type': 'image/webp'})


# ================================================================== tables
def cols(s):
    out = []
    for part in s.split():
        p = part.split(':')
        out.append({'name': p[0], 'type': p[1] if len(p) > 1 else 'text', 'length': p[2] if len(p) > 2 else ('255' if len(p) == 1 or p[1] == 'text' else '')})
    return out


TABLES = {
    'rnt_category': ('cat_name:text:60 cat_picture:text:20 cat_service_days:int cat_active:bool', False),
    'rnt_customer': ('cus_number:text:20 cus_name:text:120 cus_contact:text:80 cus_email:text:120 cus_phone:text:40 cus_street:text:120 cus_city:text:80 '
                     'cus_discount:decimal:5,2 cus_user_id:text:25 cus_active:bool cus_notes:longtext', True),
    'rnt_equipment': ('eqp_number:text:20 eqp_name:text:120 eqp_rnt_category_id:id eqp_branch:text:20 eqp_serial:text:40 eqp_status:text:20 '
                      'eqp_day_rate:decimal:10,2 eqp_price:decimal:12,2 eqp_bought:date eqp_last_service:date eqp_next_service:date eqp_photo:longtext eqp_notes:longtext', True),
    'rnt_document': ('doc_rnt_equipment_id:id doc_title:text:120 doc_valid_until:date doc_file:longtext', False),
    'rnt_contract': ('con_number:text:20 con_rnt_customer_id:id con_branch:text:20 con_start:date con_end:date con_days:int con_status:text:20 con_delivery:text:20 '
                     'con_site:text:200 con_subtotal:decimal:12,2 con_discount:decimal:5,2 con_total:decimal:12,2 con_notes:longtext con_internal:longtext '
                     'con_approved_by:text:25 con_approved_at:datetime con_approved_discount:decimal:5,2 con_approval_note:text:500', True),
    'rnt_contract_item': ('cit_rnt_contract_id:id cit_rnt_equipment_id:id cit_rate:decimal:10,2 cit_amount:decimal:12,2', False),
    'rnt_handover': ('han_rnt_contract_id:id han_type:text:10 han_at:datetime han_by:text:25 han_person:text:80 han_clean:bool han_complete:bool han_explained:bool '
                     'han_condition:text:20 han_rnt_equipment_id:id han_damage:longtext han_photo1:longtext han_photo2:longtext han_notes:longtext han_booked:bool', True),
    'rnt_workorder': ('wor_number:text:20 wor_rnt_equipment_id:id wor_rnt_handover_id:id wor_type:text:20 wor_priority:text:20 wor_status:text:20 wor_due:date '
                      'wor_technician_id:text:25 wor_title:text:160 wor_description:longtext wor_result:longtext wor_hours:decimal:6,2 wor_cost:decimal:10,2 wor_done_at:datetime', True),
    'rnt_invoice': ('inv_number:text:20 inv_rnt_contract_id:id inv_rnt_customer_id:id inv_date:date inv_due:date inv_net:decimal:12,2 inv_tax_rate:decimal:5,2 '
                    'inv_tax:decimal:12,2 inv_total:decimal:12,2 inv_status:text:20 inv_paid_on:date', True),
    'rnt_invoice_item': ('iit_rnt_invoice_id:id iit_order:int iit_text:text:200 iit_days:int iit_rate:decimal:10,2 iit_amount:decimal:12,2', False),
}
AUDIT = {t for t, (c, a) in TABLES.items() if a}


def rec(table, rid, row, created=None, by='rnt_carl'):
    r = {table + '_id': rid, **row}
    if table in AUDIT:
        c = (created or d(-200)) + ' 08:30:00'
        r.update(created_at=c, created_by=by, updated_at=c, updated_by=by)
    rows.append([table, {k: v for k, v in r.items() if v is not None}])


# ================================================================== forms
N2, N0, DT, DTT = 'N|1,000.00', 'N|1,000', 'D|dd.mm.yyyy', 'D|dd.mm.yyyy hh:nn'
OID: dict[tuple[str, str], str] = {}                                # (form code, object id) → zzzzsys_object_id
BID: dict[tuple[str, str], str] = {}                                # (form code, column title) → zzzzsys_browse_id
READONLY = ('rnt_eq_rental', 'rnt_eq_service', 'rnt_cus_contract', 'rnt_con_handover', 'rnt_con_invoice', 'rnt_invoice_item')   # sub-forms that only show what other forms wrote
counter = {'o': 0, 'tab': 0, 'br': 0, 'ev': 0}


def nxt(k):
    counter[k] += 1
    return counter[k]


def fid(code):
    return 'rnt' + code[4:].replace('_', '')


def php_row(pid, code, desc, text, system=True, **more):
    add('zzzzsys_php', {'zzzzsys_php_id': pid, 'sph_code': code, 'sph_description': desc, 'sph_group': 'nubuilder' if system else 'rnt', 'sph_php': text.strip() + '\n',
        'sph_system': '1' if system else '0', 'sph_global': '0', 'sph_demo': '1' if system else '0', 'sph_template': '0', 'sph_hide': '1' if system else '0',
        **({} if system else {'sph_status': '1', 'sph_javascript_active': '0', 'sph_run': 'hide'}), **more})


def form(code, desc, typ='browseedit', table=None, sql=None, title=None, nunext=None, css=None, edit_js=None, browse_js=None, tabs=(), columns=(), hooks=None, per=20):
    f = fid(code)
    n = {'layout': 'grid', **(nunext or {})}
    form_row: list = ['zzzzsys_form', None]
    rows.append(form_row)
    for i, (ctitle, display, width, more) in enumerate(columns, 1):
        bid = f"rnt_br_{nxt('br'):03d}"
        BID[code, ctitle] = bid
        more = dict(more)
        al, fm = more.pop('align', 'l'), more.pop('format', None)
        add('zzzzsys_browse', {'zzzzsys_browse_id': bid, 'sbr_zzzzsys_form_id': f, 'sbr_title': ctitle, 'sbr_display': display, 'sbr_align': al, 'sbr_format': fm, 'sbr_order': i * 10,
            'sbr_width': width, 'sbr_json': js({'nunext': more}) if more else None})
    for ti, (ttitle, objects) in enumerate(tabs, 1):
        tid = f"rnt_tab_{nxt('tab'):03d}"
        OID[code, 'tab:' + ttitle] = tid
        add('zzzzsys_tab', {'zzzzsys_tab_id': tid, 'syt_zzzzsys_form_id': f, 'syt_title': ttitle, 'syt_order': ti * 10, 'syt_access': '0'})
        top = 20
        boxes: dict[str, dict] = {}
        for oi, o in enumerate(objects, 1):
            o = dict(o)
            oid = f"rnto{nxt('o'):03d}"
            OID[code, o['id']] = oid
            h = o.pop('h', 30 if o['type'] == 'run' else 22)
            nx = {k: o.pop(k) for k in ('row', 'span', 'box', 'alltabs', 'suggest', 'calendar', 'phone_fold', 'container', 'anchor', 'fit', 'help', 'phone') if k in o}
            if 'row' in nx:
                nx['col'] = oi * 10
            ev = o.pop('events', {})
            ab = o.pop('ab', None)
            left, t = o.pop('left', 170), o.pop('top', None)
            flow = t is None
            if flow:                    # the grid decides in nuBuilder Next; nuBuilder Forte shows the objects below each other
                t = top
                top += (24 if o['type'] == 'contentbox' else h + 10)
            if flow and nx.get('box') in boxes:  # Forte: the box ends below its last object
                boxes[nx['box']]['sob_all_height'] = top - boxes[nx['box']]['sob_all_top'] + 4
            base = {'zzzzsys_object_id': oid, 'sob_all_zzzzsys_form_id': f, 'sob_all_table': table, 'sob_all_type': o.pop('type'), 'sob_all_id': o.pop('id'), 'sob_all_label': o.pop('label', ''),
                'sob_all_zzzzsys_tab_id': tid, 'sob_all_order': oi * 10, 'sob_all_top': t, 'sob_all_left': left if 'alltabs' not in nx or nx.get('box') else 20, 'sob_all_width': o.pop('w', 250),
                'sob_all_height': h, 'sob_all_cloneable': o.pop('clone', '1'), 'sob_all_align': o.pop('align', 'left'), 'sob_all_validate': o.pop('must', '0'), 'sob_all_access': o.pop('access', '0'),
                'sob_select_2': '0', 'sob_input_file_target': '0', 'sob_all_json': js({'nunext': nx}) if nx else None}
            base.update(o)
            if code in READONLY and base['sob_all_access'] == '0':
                base['sob_all_access'] = '1'
            if base['sob_all_type'] == 'contentbox':
                base['sob_all_left'], base['sob_all_width'] = 20, base['sob_all_width'] if base['sob_all_width'] > 250 else 760
                boxes[base['sob_all_id']] = base
            rows.append(['zzzzsys_object', base])
            for en, code_js in ev.items():
                add('zzzzsys_event', {'zzzzsys_event_id': f"rnt_ev_{nxt('ev'):03d}", 'sev_zzzzsys_object_id': oid, 'sev_event': en, 'sev_javascript': code_js})
            if ab:
                php_row(oid + '_AB', oid + '_AB', 'System PHP', ab)
    for hk, text in (hooks or {}).items():
        php_row(f + '_' + hk, f + '_' + hk, 'System PHP', text)
    if callable(n.get('_late')):
        n.update(n.pop('_late')())
    form_row[1] = {k: v for k, v in {'zzzzsys_form_id': f, 'sfo_type': typ, 'sfo_code': code, 'sfo_description': desc, 'sfo_group': 'rnt', 'sfo_status': '1',
        'sfo_breadcrumb_title': title or '|' + desc, 'sfo_table': table, 'sfo_primary_key': table + '_id' if table else None, 'sfo_browse_rows_per_page': per, 'sfo_browse_title_multiline': '0',
        'sfo_browse_sql': sql, 'sfo_browse_javascript': browse_js, 'sfo_edit_javascript': edit_js, 'sfo_style': css, 'sfo_json': js({'nunext': n})}.items() if v is not None}


def txt(i, label, row, span, **k):
    return {'type': 'input', 'sob_input_type': k.pop('kind', 'text'), 'id': i, 'label': label, 'row': row, 'span': span, **k}


def num(i, label, row, span, f=N2, **k):
    return txt(i, label, row, span, kind='nuNumber', sob_input_format=f, align='right', w=k.pop('w', 110), **k)


def date(i, label, row, span, f=DT, **k):
    return txt(i, label, row, span, kind='nuDate', sob_input_format=f, w=k.pop('w', 130), **k)


def sel(i, label, row, span, opts, **k):
    return {'type': 'select', 'id': i, 'label': label, 'row': row, 'span': span, 'sob_select_sql': opts, 'w': k.pop('w', 160), **k}


def look(i, label, row, span, fcode, c, ds, **k):
    return {'type': 'lookup', 'id': i, 'label': label, 'row': row, 'span': span, 'sob_lookup_zzzzsys_form_id': fid(fcode), 'sob_lookup_code': c,
    'sob_lookup_description': ds, 'sob_lookup_description_width': k.pop('dw', 200), 'sob_lookup_autocomplete': '1', 'sob_input_type': 'text', 'w': k.pop('w', 110), **k}


def area(i, label, row, span, **k):
    return {'type': 'textarea', 'id': i, 'label': label, 'row': row, 'span': span, 'h': k.pop('h', 60), 'w': 400, **k}


def box(i, label, row, span=12, **k):
    return {'type': 'contentbox', 'id': i, 'label': label, 'row': row, 'span': span, 'w': k.pop('w', 760), 'h': k.pop('h', 120), **k}


def sub(i, label, fcode, fk, row=1, edit=True, **k):
    return {'type': 'subform', 'id': i, 'label': label, 'row': row, 'span': 12, 'sob_subform_zzzzsys_form_id': fid(fcode), 'sob_subform_foreign_key': fk,
    'sob_subform_add': '1' if edit else '0', 'sob_subform_delete': '1' if edit else '0', 'sob_subform_type': 'g', 'w': 760, 'h': k.pop('h', 220), 'fit': True, **({} if edit else {'access': '1'}), **k}


def html(i, row, code, span=12, **k):
    return {'type': 'html', 'id': i, 'row': row, 'span': span, 'sob_html_code': code, 'w': 700, 'h': k.pop('h', 60), **k}


def run(i, label, row, span, fcode, rid=None, kind='F', **k):
    return {'type': 'run', 'id': i, 'label': label, 'row': row, 'span': span, 'sob_run_zzzzsys_form_id': fcode, 'sob_run_method': 'b', 'sob_run_target': k.pop('target', '0'),
    'sob_run_type': kind, 'sob_run_id': rid, 'w': 180, **k}


def btn(i, label, row, span, code, **k):
    return {'type': 'input', 'sob_input_type': 'button', 'id': i, 'label': label, 'row': row, 'span': span, 'w': 180, 'h': 30, 'events': {'onclick': code}, **k}


def badge(*r):
    C = {'green': ('#d1e7dd', '#0f5132'), 'blue': ('#cfe2ff', '#084298'), 'orange': ('#ffe5d0', '#984c0c'), 'red': ('#f8d7da', '#842029'), 'grey': ('#e2e3e5', '#41464b'), 'yellow': ('#fff3cd', '#664d03')}
    return [{'equals': v, 'bg': C[c][0], 'color': C[c][1], **({'icon': i} if i else {})} for v, c, i in r]


def case(col, opts):
    p = opts.split('|')
    return 'CASE ' + col + ''.join(f" WHEN '{p[i]}' THEN '{p[i + 1]}'" for i in range(0, len(p), 2)) + " ELSE '' END"


BRANCH = 'North|North|South|South'
ST_EQ = 'available|Available|rented|Rented|service|In service|retired|Retired'
ST_CON = 'approval|Waiting for approval|reserved|Reserved|out|Out|returned|Returned|cancelled|Cancelled'
ST_WOR = 'open|Open|progress|In progress|done|Done'
ST_INV = 'open|Open|overdue|Overdue|paid|Paid'
TYPE_WOR = 'service|Service|repair|Repair|inspection|Inspection'
PRIO = 'high|High|normal|Normal|low|Low'
HAN = 'out|Hand over|in|Take back'
B_CON = badge(('Waiting for approval', 'yellow', 'hourglass-split'), ('Reserved', 'blue', 'calendar-check'), ('Out', 'orange', 'truck'), ('Returned', 'green', 'check-circle'), ('Cancelled', 'grey', None))
B_EQ = badge(('Available', 'green', 'check-circle'), ('Rented', 'orange', 'truck'), ('In service', 'red', 'wrench'), ('Retired', 'grey', None))
B_INV = badge(('Open', 'blue', None), ('Overdue', 'red', 'alarm'), ('Paid', 'green', 'check-circle'))
B_WOR = badge(('Open', 'blue', None), ('In progress', 'orange', 'wrench'), ('Done', 'green', 'check-circle'))
B_PRIO = badge(('High', 'red', None), ('Normal', 'grey', None), ('Low', 'grey', None))
NAME = "(SELECT sus_name FROM zzzzsys_user WHERE zzzzsys_user_id = %s)"


def rule(rid, name, when, check, msg, field, kind='error'):
    def c(items):
        return {'op': 'and', 'items': [{'f': a, 'o': b, **({'v': v[0]} if v else {})} for a, b, *v in items]}

    return {'id': rid, 'on': True, 'name': name, 'kind': kind, 'scope': '', 'when': c(when) if when else None, 'check': c(check), 'msg': msg, 'field': field}
