#!/usr/bin/env python3
"""
Writes install/samples/rental.json – the sample application "Equipment rental" (read by core/nusampleset.php).

    python3 -B dev/samples/rental.py

The sample is described here, not captured: every id is readable and stays the same from run to run, the data comes from a fixed seed.
Change a part, raise VERSION, add a line to CHANGES (rental_base.py) and run it again. Parts: rental_base.py (tables, helpers), rental_data.py,
rental_forms.py, rental_rest.py (code, rights, start pages, dashboards, reports, help pages, project) – imported in this order, each adds its rows. The pictures in rental_img/ are drawn by rental_img.js.
"""
import json
import os

from rental_base import CHANGES, ROOT, TABLES, TODAY, VERSION, cols, rows
from rental_data import numbers, workorders
from rental_rest import API_CLIENTS, USER_FIELDS, USERS, WEBHOOKS

# ================================================================== write
# system rows first, then the tables' rows (a JSON that is easy to read from the top)
rows.sort(key=lambda r: 1 if r[0] in TABLES else 0)
indexes = {t: [c['name'] for c in cols(s) if c['type'] == 'id'] for t, (s, a) in TABLES.items()}
out = {'key': 'rental', 'version': VERSION, 'prefix': 'rnt_', 'home': 'rnthome', 'date_ref': TODAY.isoformat(), 'changes': CHANGES,
       'tables': {t: {'columns': cols(s), 'audit': a} for t, (s, a) in TABLES.items()}, 'indexes': {k: v for k, v in indexes.items() if v},
       'user_fields': USER_FIELDS, 'webhooks': WEBHOOKS, 'api_clients': API_CLIENTS, 'rows': rows, 'users': USERS}
ids = [(t, r[t + '_id']) for t, r in rows]
if len(ids) != len(set(ids)):
    raise SystemExit('ids are not unique')
path = os.path.join(ROOT, 'install', 'samples', 'rental.json')
with open(path, 'w', encoding='utf-8') as fh:
    fh.write(json.dumps(out, ensure_ascii=False, indent=1) + '\n')
print(path, os.path.getsize(path) // 1024, 'KB,', len(rows), 'rows,', numbers['con'] - 1000, 'contracts,', numbers['inv'] - 5000, 'invoices,', len(workorders), 'work orders')
