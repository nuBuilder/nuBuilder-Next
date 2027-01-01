#!/usr/bin/env python3
"""
Writes install/samples/rental.json – the sample application "Equipment rental" (read by core/nusampleset.php).

    python3 -I dev/samples/rental.py

The sample is described here, not captured: every id is readable and stays the same from run to run, the data comes from a fixed seed.
Change this file, raise VERSION, add a line to CHANGES and run it again. Parts: base (row helpers) · tables · data · forms · code · rights ·
start pages, dashboards, reports · help pages, project. The pictures in rental_img/ are drawn by rental_img.js.
"""
import base64, datetime as dt, json, os, random, re

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(os.path.dirname(HERE))
VERSION = 3
CHANGES = {'1': 'First version: equipment, contracts with calendar and approval, handover and return on the phone, work orders, invoices, '
                'five roles with their own start pages and dashboards, help pages and a project.',
           '2': 'Availability board (custom page rnt_board: one row per machine, free days at a glance, reserve by dragging), a webhook for handovers, a REST API client '
                'for a web shop (both switched off), and a guided tour for every role.',
           '3': 'The tile "Guided tour" also starts the tour where code of the application changes the address of the page.'}
TODAY = dt.date(2027, 1, 1)              # the sample's dates are moved by the days between this date and the day it is installed
random.seed(20270101)
rows = []


def d(days):
    return (TODAY + dt.timedelta(days=days)).isoformat()


def add(table, row):
    rows.append([table, {k: v for k, v in row.items() if v is not None}])


def js(x):
    return json.dumps(x, ensure_ascii=False, separators=(',', ':'))


def picture(name):
    raw = open(os.path.join(HERE, 'rental_img', name + '.webp'), 'rb').read()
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


# ================================================================== data
CATS = [('earth', 'Excavators and loaders', 120), ('lift', 'Lifting platforms', 90), ('compact', 'Compaction', 120), ('power', 'Generators', 90),
        ('pump', 'Pumps', 180), ('light', 'Site lighting', 180), ('event', 'Event equipment', 365), ('tool', 'Hand tools', 180)]
for i, (k, n, s) in enumerate(CATS, 1):
    rec('rnt_category', f'rnt_cat_{i:02d}', {'cat_name': n, 'cat_picture': k, 'cat_service_days': s, 'cat_active': 1})

EQ = [  # category, name, day rate, price
    (1, 'Mini excavator 1.8 t', 145, 28500), (1, 'Mini excavator 1.8 t', 145, 28500), (1, 'Mini excavator 3.5 t', 195, 46800), (1, 'Compact excavator 8 t', 320, 98000),
    (1, 'Wheel loader 0.8 m³', 240, 62000), (1, 'Skid steer loader', 185, 39500), (1, 'Dumper 1.5 t', 120, 21500),
    (2, 'Scissor lift 8 m', 95, 14200), (2, 'Scissor lift 8 m', 95, 14200), (2, 'Scissor lift 12 m', 135, 23800), (2, 'Boom lift 16 m', 210, 58000), (2, 'Trailer lift 12 m', 125, 26500),
    (3, 'Plate compactor 90 kg', 38, 2100), (3, 'Plate compactor 90 kg', 38, 2100), (3, 'Plate compactor 160 kg', 55, 4300), (3, 'Trench roller', 165, 32000), (3, 'Rammer 60 kg', 42, 2600),
    (4, 'Generator 6 kVA', 45, 2900), (4, 'Generator 20 kVA', 85, 11800), (4, 'Generator 60 kVA', 160, 26400), (4, 'Generator 100 kVA', 230, 39000),
    (5, 'Submersible pump 400 l/min', 32, 1150), (5, 'Submersible pump 400 l/min', 32, 1150), (5, 'Dewatering pump 1200 l/min', 78, 6900),
    (6, 'Lighting tower LED', 88, 12500), (6, 'Lighting tower LED', 88, 12500), (6, 'Balloon light 1000 W', 48, 3100),
    (7, 'Party tent 5 × 10 m', 190, 7800), (7, 'Party tent 4 × 6 m', 120, 4200), (7, 'Tables and benches, 10 sets', 45, 1900), (7, 'Mobile stage 24 m²', 260, 18500),
    (8, 'Demolition hammer 16 kg', 36, 1650), (8, 'Demolition hammer 16 kg', 36, 1650), (8, 'Core drill 250 mm', 58, 3900), (8, 'Floor grinder', 64, 4700), (8, 'Cut-off saw 350 mm', 34, 1250)]
eqp = []
for i, (c, n, rate, price) in enumerate(EQ, 1):
    days = CATS[c - 1][2]
    last = -random.randint(5, max(6, days - 12))
    e = {'id': f'rnt_eqp_{i:02d}', 'cat': c, 'name': n, 'rate': rate, 'price': price, 'branch': 'North' if i % 3 else 'South', 'busy': [], 'last': last, 'next': last + days, 'status': 'available'}
    eqp.append(e)
for i, off in ((7, 3), (18, 5), (24, 6)):      # due for service within a week: the nightly procedure finds them
    eqp[i]['next'] = off
    eqp[i]['last'] = off - CATS[eqp[i]['cat'] - 1][2]
eqp[15]['status'] = 'service'
eqp[22]['status'] = 'service'
eqp[35]['status'] = 'retired'

CUS = [('Bauwerk Hoffmann', 'Bella Hoffmann', 'Mill Street 4', 'Northfield', 5, 'rnt_bella'), ('Rossi Costruzioni', 'Oscar Rossi', 'Harbour Road 18', 'Eastport', 0, 'rnt_oscar'),
       ('Green Garden Landscaping', 'Ivy Carter', 'Orchard Lane 7', 'Northfield', 5, None), ('City Events', 'Noah Jensen', 'Market Square 1', 'Riverton', 10, None),
       ('Dupont & Fils', 'Luc Dupont', 'Station Road 33', 'Westbridge', 0, None), ('Alpine Roofing', 'Mila Novak', 'Hill Street 12', 'Highgate', 5, None),
       ('Lindqvist Facades', 'Elsa Lindqvist', 'Canal Street 9', 'Eastport', 0, None), ('Brightside Festival', 'Owen Blake', 'Park Avenue 2', 'Riverton', 8, None),
       ('Kowalski Tiefbau', 'Adam Kowalski', 'Quarry Road 21', 'Highgate', 10, None), ('Santos Painting', 'Rita Santos', 'Bridge Street 15', 'Westbridge', 0, None),
       ('Meadow Farm', 'George Hill', 'Meadow Lane 1', 'Northfield', 0, None), ('School of Riverton', 'Anna Weiss', 'School Street 5', 'Riverton', 5, None)]
SITES = ['New warehouse, gate 2', 'Old town, pedestrian area', 'School extension', 'Motorway bridge', 'Riverside park', 'Housing estate, block C', 'Town hall roof', 'Industrial area, hall 7']
for i, (n, c, s, t, disc, u) in enumerate(CUS, 1):
    dom = re.sub(r'[^a-z]', '', n.lower())
    rec('rnt_customer', f'rnt_cus_{i:02d}', {'cus_number': str(200 + i), 'cus_name': n, 'cus_contact': c, 'cus_email': c.split()[0].lower() + '@' + dom + '.example.com',
        'cus_phone': f'+1 555 {100 + i * 7} {2000 + i * 131}', 'cus_street': s, 'cus_city': t, 'cus_discount': disc, 'cus_user_id': u, 'cus_active': 1,
        'cus_notes': 'Pays on time. Calls before every delivery.' if i % 4 == 1 else None}, d(-400 + i * 9))

DAMAGE = ['Hydraulic hose leaks at the boom.', 'Left rear tyre cut, needs a new one.', 'Starter cord torn, housing cracked.']
con_no, inv_no, wor_no = 1000, 5000, 300
workorders, handovers, invoices = [], [], []


def free(e, a, b):
    return all(b < x or a > y for x, y in e['busy'])


def contract(start, length, status, cus=None, disc=None, n=None, want=None):
    global con_no
    end = start + length - 1
    branch = random.choice(['North', 'North', 'South'])
    pool = [e for e in eqp if e['status'] not in ('retired', 'service') and free(e, start, end) and (want is None or e['cat'] in want)]
    own = [e for e in pool if e['branch'] == branch] or pool
    take = random.sample(own, min(len(own), n or random.choice([1, 1, 2, 2, 3])))
    if not take:
        return None
    con_no += 1
    i = con_no - 1000
    cid = f'rnt_con_{i:03d}'
    cus = cus or random.randint(1, len(CUS))
    disc = CUS[cus - 1][4] if disc is None else disc
    sub = 0
    for k, e in enumerate(take, 1):
        if status != 'cancelled':
            e['busy'].append((start, end if status != 'out' else max(end, 0)))
        if status == 'out':
            e['status'] = 'rented'
        sub += e['rate'] * length
        rec('rnt_contract_item', f'rnt_cit_{i:03d}_{k}', {'cit_rnt_contract_id': cid, 'cit_rnt_equipment_id': e['id'], 'cit_rate': e['rate'], 'cit_amount': e['rate'] * length})
    total = round(sub * (1 - disc / 100), 2)
    made = min(start - random.randint(1, 9), -1)
    appr = disc > 10 and status != 'approval'
    rec('rnt_contract', cid, {'con_number': str(con_no), 'con_rnt_customer_id': f'rnt_cus_{cus:02d}', 'con_branch': branch, 'con_start': d(start), 'con_end': d(end), 'con_days': length,
        'con_status': status, 'con_delivery': random.choice(['pickup', 'pickup', 'delivery']), 'con_site': random.choice(SITES), 'con_subtotal': sub, 'con_discount': disc, 'con_total': total,
        'con_notes': random.choice([None, None, 'Delivery before 7:30, please.', 'Operator brings his own safety gear.']),
        'con_internal': random.choice([None, None, None, 'Ask for the deposit next time.']),
        'con_approved_by': 'rnt_mona' if appr else None, 'con_approved_at': d(made) + ' 11:20:00' if appr else None, 'con_approved_discount': disc if appr else None,
        'con_approval_note': 'Long rental, fine.' if appr else None}, d(made), random.choice(['rnt_carl', 'rnt_carl', 'rnt_mona']))
    return {'id': cid, 'no': con_no, 'cus': cus, 'start': start, 'end': end, 'days': length, 'items': take, 'sub': sub, 'disc': disc, 'total': total, 'branch': branch, 'status': status}


def handover(c, typ, day, dmg=None):
    i = len(handovers) + 1
    hid = f'rnt_han_{i:03d}'
    e = c['items'][0] if dmg is not None else None
    handovers.append(hid)
    rec('rnt_handover', hid, {'han_rnt_contract_id': c['id'], 'han_type': typ, 'han_at': d(day) + (' 07:%02d:00' % random.randint(5, 55) if typ == 'out' else ' 16:%02d:00' % random.randint(5, 55)),
        'han_by': 'rnt_wanda', 'han_person': CUS[c['cus'] - 1][1], 'han_clean': 1, 'han_complete': 1, 'han_explained': 1 if typ == 'out' else 0,
        'han_condition': 'damaged' if e else 'ok', 'han_rnt_equipment_id': e['id'] if e else None, 'han_damage': DAMAGE[dmg] if e else None,
        'han_photo1': picture(CATS[e['cat'] - 1][0]) if e else None, 'han_booked': 1}, d(day), 'rnt_wanda')
    if e:
        workorder(e, 'repair', 'high', 'done' if day < -20 else 'open', day + 3, 'Damage after rental ' + str(c['no']), DAMAGE[dmg], hid, day)
    return hid


def workorder(e, typ, prio, status, due, title, text, hid=None, made=None):
    global wor_no
    wor_no += 1
    done = status == 'done'
    hours = random.choice([1, 1.5, 2, 2.5, 4]) if done else None
    workorders.append(wor_no)
    rec('rnt_workorder', f'rnt_wor_{wor_no}', {'wor_number': str(wor_no), 'wor_rnt_equipment_id': e['id'], 'wor_rnt_handover_id': hid, 'wor_type': typ, 'wor_priority': prio, 'wor_status': status,
        'wor_due': d(due), 'wor_technician_id': 'rnt_theo' if status != 'open' or prio == 'high' else None, 'wor_title': title, 'wor_description': text,
        'wor_result': ('Repaired and tested.' if typ == 'repair' else 'Oil and filters changed, safety check passed.') if done else None, 'wor_hours': hours,
        'wor_cost': round(hours * 75 + random.choice([0, 40, 120, 260]), 2) if done else None, 'wor_done_at': d(due) + ' 15:10:00' if done else None}, d(made if made is not None else due - 6), 'rnt_theo')


def invoice(c, day):
    global inv_no
    inv_no += 1
    iid = f'rnt_inv_{inv_no}'
    net, rate = c['total'], 10
    tax = round(net * rate / 100, 2)
    due = day + 30
    late = random.random() < .16
    paid = due < 0 and not late or day < -12 and random.random() < .3
    rec('rnt_invoice', iid, {'inv_number': str(inv_no), 'inv_rnt_contract_id': c['id'], 'inv_rnt_customer_id': f"rnt_cus_{c['cus']:02d}", 'inv_date': d(day), 'inv_due': d(due), 'inv_net': net,
        'inv_tax_rate': rate, 'inv_tax': tax, 'inv_total': round(net + tax, 2), 'inv_status': 'paid' if paid else ('overdue' if due < 0 else 'open'),
        'inv_paid_on': d(min(-1, day + random.randint(6, 29))) if paid else None}, d(day))
    k = 0
    for e in c['items']:
        k += 1
        rec('rnt_invoice_item', f'rnt_iit_{inv_no}_{k}', {'iit_rnt_invoice_id': iid, 'iit_order': k * 10, 'iit_text': e['name'] + ' (' + 'E-' + e['id'][-2:] + ')', 'iit_days': c['days'],
            'iit_rate': e['rate'], 'iit_amount': e['rate'] * c['days']})
    if c['disc']:
        rec('rnt_invoice_item', f'rnt_iit_{inv_no}_{k + 1}', {'iit_rnt_invoice_id': iid, 'iit_order': (k + 1) * 10, 'iit_text': f"Discount {c['disc']:g} %", 'iit_amount': round(c['total'] - c['sub'], 2)})


dmg_at = {14: 0, 37: 1, 58: 2}
start = -175
n = 0
while start < -4:
    length = random.choice([1, 2, 2, 3, 4, 5, 5, 7, 10, 14])
    if start + length - 1 <= -2:
        c = contract(start, length, 'returned', disc=15 if n == 21 else None)
        if c:
            n += 1
            handover(c, 'out', c['start'])
            handover(c, 'in', c['end'], dmg_at.get(n))
            if c['end'] < -3:
                invoice(c, min(-1, c['end'] + random.randint(1, 3)))
    start += random.choice([1, 2, 2, 3, 3])
for s, ln, cu in ((-9, 7, 5), (-6, 4, 9), (-5, 9, 1), (-4, 12, 9), (-3, 5, 2), (-2, 10, 4), (-2, 3, 6), (-1, 6, 7)):      # out now; the first two are overdue, one comes back today
    c = contract(s, ln, 'out', cus=cu)
    handover(c, 'out', s)
for s, ln, cu in ((0, 5, 3), (0, 2, 8), (1, 7, 1), (2, 4, 10), (3, 3, 11), (5, 5, 2), (7, 10, 9), (9, 2, 8), (12, 6, 5), (15, 4, 6), (20, 5, 12), (26, 3, 4)):
    contract(s, ln, 'reserved', cus=cu)
wait = [contract(4, 14, 'approval', cus=9, disc=18, n=3), contract(10, 3, 'approval', cus=8, disc=15, n=2, want=(4, 6, 7))]
contract(-20, 4, 'cancelled', cus=10)
contract(6, 2, 'cancelled', cus=12)

for e in eqp:
    if e['last'] < -8 and e['id'][-1] in '1470':
        workorder(e, 'service', 'normal', 'done', e['last'], 'Regular service', 'Regular service by the service interval of the category.')
workorder(eqp[15], 'repair', 'high', 'progress', 1, 'Drum vibration too weak', 'Customer says the roller hardly vibrates. Check the belt and the exciter.')
workorder(eqp[22], 'repair', 'normal', 'open', 2, 'Pump does not start', 'Float switch stuck? Test in the tank.')
workorder(eqp[9], 'inspection', 'normal', 'open', 8, 'Yearly safety inspection', 'Inspection by the book: platform, guard rails, emergency lowering.')
for i, e in enumerate(eqp, 1):
    rec('rnt_equipment', e['id'], {'eqp_number': f'E-{i:02d}', 'eqp_name': e['name'], 'eqp_rnt_category_id': f"rnt_cat_{e['cat']:02d}", 'eqp_branch': e['branch'],
        'eqp_serial': f"SN{random.randint(100000, 999999)}", 'eqp_status': e['status'], 'eqp_day_rate': e['rate'], 'eqp_price': e['price'], 'eqp_bought': d(-random.randint(250, 1900)),
        'eqp_last_service': d(e['last']), 'eqp_next_service': d(e['next']), 'eqp_photo': picture(CATS[e['cat'] - 1][0]),
        'eqp_notes': 'Sold next spring, no longer rented out.' if e['status'] == 'retired' else None}, d(-240), 'rnt_mona')
    if e['cat'] in (1, 2):
        rec('rnt_document', f'rnt_doc_{i:02d}', {'doc_rnt_equipment_id': e['id'], 'doc_title': 'Safety certificate', 'doc_valid_until': d(random.randint(20, 330))})

# the two contracts that wait for approval are in the manager's bell from the start
for i, c in enumerate(wait, 1):
    add('zzzzsys_nunext_notification', {'zzzzsys_nunext_notification_id': f'rnt_ntf_{i}', 'title': f"Discount {c['disc']} % on contract {c['no']}",
        'body': f"{CUS[c['cus'] - 1][0]} · total {c['total']:,.2f} · from Carl Meyer", 'format': 'text', 'level': 'warning', 'link': 'index.php?p=form&f=rntcontract&r=' + c['id'],
        'audience': js({'access': ['rnt_manager']}), 'mode': 'live', 'publish_at': d(-1) + f' 1{i}:05:00', 'pinned': '0', 'must_confirm': '0', 'email': '0', 'status': 'published',
        'created_at': d(-1) + f' 1{i}:05:00', 'created_by': 'rnt_carl', 'created_by_id': 'rnt_carl', 'updated_at': d(-1) + f' 1{i}:05:00', 'ref': 'rnt_contract:' + c['id'],
        'actions': js({'list': [{'label': 'Approve', 'procedure': 'rnt_approve', 'style': 'success', 'comment': True, 'comment_required': False},
                                {'label': 'Refuse', 'procedure': 'rnt_refuse', 'style': 'danger', 'comment': True, 'comment_required': True}], 'vars': {'APPROVE_ID': c['id']}})})

# ================================================================== forms
N2, N0, DT, DTT = 'N|1,000.00', 'N|1,000', 'D|dd.mm.yyyy', 'D|dd.mm.yyyy hh:nn'
OID = {}                                # (form code, object id) → zzzzsys_object_id
BID = {}                                # (form code, column title) → zzzzsys_browse_id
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
    form_row = ['zzzzsys_form', None]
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
        top, boxes = 20, {}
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


def txt(i, l, row, span, **k): return {'type': 'input', 'sob_input_type': k.pop('kind', 'text'), 'id': i, 'label': l, 'row': row, 'span': span, **k}
def num(i, l, row, span, f=N2, **k): return txt(i, l, row, span, kind='nuNumber', sob_input_format=f, align='right', w=k.pop('w', 110), **k)
def date(i, l, row, span, f=DT, **k): return txt(i, l, row, span, kind='nuDate', sob_input_format=f, w=k.pop('w', 130), **k)
def sel(i, l, row, span, opts, **k): return {'type': 'select', 'id': i, 'label': l, 'row': row, 'span': span, 'sob_select_sql': opts, 'w': k.pop('w', 160), **k}
def look(i, l, row, span, fcode, c, ds, **k): return {'type': 'lookup', 'id': i, 'label': l, 'row': row, 'span': span, 'sob_lookup_zzzzsys_form_id': fid(fcode), 'sob_lookup_code': c,
    'sob_lookup_description': ds, 'sob_lookup_description_width': k.pop('dw', 200), 'sob_lookup_autocomplete': '1', 'sob_input_type': 'text', 'w': k.pop('w', 110), **k}
def area(i, l, row, span, **k): return {'type': 'textarea', 'id': i, 'label': l, 'row': row, 'span': span, 'h': k.pop('h', 60), 'w': 400, **k}
def box(i, l, row, span=12, **k): return {'type': 'contentbox', 'id': i, 'label': l, 'row': row, 'span': span, 'w': k.pop('w', 760), 'h': k.pop('h', 120), **k}
def sub(i, l, fcode, fk, row=1, edit=True, **k): return {'type': 'subform', 'id': i, 'label': l, 'row': row, 'span': 12, 'sob_subform_zzzzsys_form_id': fid(fcode), 'sob_subform_foreign_key': fk,
    'sob_subform_add': '1' if edit else '0', 'sob_subform_delete': '1' if edit else '0', 'sob_subform_type': 'g', 'w': 760, 'h': k.pop('h', 220), 'fit': True, **({} if edit else {'access': '1'}), **k}
def html(i, row, code, span=12, **k): return {'type': 'html', 'id': i, 'row': row, 'span': span, 'sob_html_code': code, 'w': 700, 'h': k.pop('h', 60), **k}
def run(i, l, row, span, fcode, rid=None, kind='F', **k): return {'type': 'run', 'id': i, 'label': l, 'row': row, 'span': span, 'sob_run_zzzzsys_form_id': fcode, 'sob_run_method': 'b', 'sob_run_target': k.pop('target', '0'),
    'sob_run_type': kind, 'sob_run_id': rid, 'w': 180, **k}
def btn(i, l, row, span, code, **k): return {'type': 'input', 'sob_input_type': 'button', 'id': i, 'label': l, 'row': row, 'span': span, 'w': 180, 'h': 30, 'events': {'onclick': code}, **k}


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
    c = lambda items: {'op': 'and', 'items': [{'f': a, 'o': b, **({'v': v[0]} if v else {})} for a, b, *v in items]}
    return {'id': rid, 'on': True, 'name': name, 'kind': kind, 'scope': '', 'when': c(when) if when else None, 'check': c(check), 'msg': msg, 'field': field}


exec(open(os.path.join(HERE, 'rental_forms.py'), encoding='utf-8').read())
exec(open(os.path.join(HERE, 'rental_rest.py'), encoding='utf-8').read())

# ================================================================== write
# system rows first, then the tables' rows (a JSON that is easy to read from the top)
rows.sort(key=lambda r: 1 if r[0] in TABLES else 0)
indexes = {t: [c['name'] for c in cols(s) if c['type'] == 'id'] for t, (s, a) in TABLES.items()}
out = {'key': 'rental', 'version': VERSION, 'prefix': 'rnt_', 'home': 'rnthome', 'date_ref': TODAY.isoformat(), 'changes': CHANGES,
       'tables': {t: {'columns': cols(s), 'audit': a} for t, (s, a) in TABLES.items()}, 'indexes': {k: v for k, v in indexes.items() if v},
       'user_fields': USER_FIELDS, 'webhooks': WEBHOOKS, 'api_clients': API_CLIENTS, 'rows': rows, 'users': USERS}
ids = [(t, r[t + '_id']) for t, r in rows]
assert len(ids) == len(set(ids)), 'ids are not unique'
path = os.path.join(ROOT, 'install', 'samples', 'rental.json')
with open(path, 'w', encoding='utf-8') as fh:
    fh.write(json.dumps(out, ensure_ascii=False, indent=1) + '\n')
print(path, os.path.getsize(path) // 1024, 'KB,', len(rows), 'rows,', con_no - 1000, 'contracts,', inv_no - 5000, 'invoices,', len(workorders), 'work orders')
