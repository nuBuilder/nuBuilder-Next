"""Part of rental.py: machines, customers, contracts, handovers, work orders and invoices (fixed seed: the same rows in every run)."""
import random
import re

from rental_base import add, d, js, picture, rec

random.seed(20270101)
CATS = [('earth', 'Excavators and loaders', 120), ('lift', 'Lifting platforms', 90), ('compact', 'Compaction', 120), ('power', 'Generators', 90),
        ('pump', 'Pumps', 180), ('light', 'Site lighting', 180), ('event', 'Event equipment', 365), ('tool', 'Hand tools', 180)]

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
CUS = [('Bauwerk Hoffmann', 'Bella Hoffmann', 'Mill Street 4', 'Northfield', 5, 'rnt_bella'), ('Rossi Costruzioni', 'Oscar Rossi', 'Harbour Road 18', 'Eastport', 0, 'rnt_oscar'),
       ('Green Garden Landscaping', 'Ivy Carter', 'Orchard Lane 7', 'Northfield', 5, None), ('City Events', 'Noah Jensen', 'Market Square 1', 'Riverton', 10, None),
       ('Dupont & Fils', 'Luc Dupont', 'Station Road 33', 'Westbridge', 0, None), ('Alpine Roofing', 'Mila Novak', 'Hill Street 12', 'Highgate', 5, None),
       ('Lindqvist Facades', 'Elsa Lindqvist', 'Canal Street 9', 'Eastport', 0, None), ('Brightside Festival', 'Owen Blake', 'Park Avenue 2', 'Riverton', 8, None),
       ('Kowalski Tiefbau', 'Adam Kowalski', 'Quarry Road 21', 'Highgate', 10, None), ('Santos Painting', 'Rita Santos', 'Bridge Street 15', 'Westbridge', 0, None),
       ('Meadow Farm', 'George Hill', 'Meadow Lane 1', 'Northfield', 0, None), ('School of Riverton', 'Anna Weiss', 'School Street 5', 'Riverton', 5, None)]
SITES = ['New warehouse, gate 2', 'Old town, pedestrian area', 'School extension', 'Motorway bridge', 'Riverside park', 'Housing estate, block C', 'Town hall roof', 'Industrial area, hall 7']
eqp: list[dict] = []
DAMAGE = ['Hydraulic hose leaks at the boom.', 'Left rear tyre cut, needs a new one.', 'Starter cord torn, housing cracked.']
numbers = {'con': 1000, 'inv': 5000, 'wor': 300}          # the last contract / invoice / work order
workorders: list[int] = []
handovers: list[str] = []


def free(e, a, b):
    return all(b < x or a > y for x, y in e['busy'])


def contract(start, length, status, cus=None, disc=None, n=None, want=None):
    end = start + length - 1
    branch = random.choice(['North', 'North', 'South'])
    pool = [e for e in eqp if e['status'] not in ('retired', 'service') and free(e, start, end) and (want is None or e['cat'] in want)]
    own = [e for e in pool if e['branch'] == branch] or pool
    take = random.sample(own, min(len(own), n or random.choice([1, 1, 2, 2, 3])))
    if not take:
        return None
    numbers['con'] += 1
    con_no = numbers['con']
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
    numbers['wor'] += 1
    wor_no = numbers['wor']
    done = status == 'done'
    hours = random.choice([1, 1.5, 2, 2.5, 4]) if done else None
    workorders.append(wor_no)
    rec('rnt_workorder', f'rnt_wor_{wor_no}', {'wor_number': str(wor_no), 'wor_rnt_equipment_id': e['id'], 'wor_rnt_handover_id': hid, 'wor_type': typ, 'wor_priority': prio, 'wor_status': status,
        'wor_due': d(due), 'wor_technician_id': 'rnt_theo' if status != 'open' or prio == 'high' else None, 'wor_title': title, 'wor_description': text,
        'wor_result': ('Repaired and tested.' if typ == 'repair' else 'Oil and filters changed, safety check passed.') if done else None, 'wor_hours': hours,
        'wor_cost': round(hours * 75 + random.choice([0, 40, 120, 260]), 2) if hours else None, 'wor_done_at': d(due) + ' 15:10:00' if done else None}, d(made if made is not None else due - 6), 'rnt_theo')


def invoice(c, day):
    numbers['inv'] += 1
    inv_no = numbers['inv']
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


def base_rows():
    """Categories, machines and customers."""
    for i, (k, n, s) in enumerate(CATS, 1):
        rec('rnt_category', f'rnt_cat_{i:02d}', {'cat_name': n, 'cat_picture': k, 'cat_service_days': s, 'cat_active': 1})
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
    for i, (company, person, street, city, disc, user) in enumerate(CUS, 1):
        dom = re.sub(r'[^a-z]', '', company.lower())
        rec('rnt_customer', f'rnt_cus_{i:02d}', {'cus_number': str(200 + i), 'cus_name': company, 'cus_contact': person, 'cus_email': person.split()[0].lower() + '@' + dom + '.example.com',
            'cus_phone': f'+1 555 {100 + i * 7} {2000 + i * 131}', 'cus_street': street, 'cus_city': city, 'cus_discount': disc, 'cus_user_id': user, 'cus_active': 1,
            'cus_notes': 'Pays on time. Calls before every delivery.' if i % 4 == 1 else None}, d(-400 + i * 9))


def story():
    """Half a year of rentals, in the order they happened."""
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


base_rows()
story()
