/* Availability board of the rental sample. Every value from the server goes into the page as text (textContent), never as HTML. */
(function () {
	'use strict';
	var boot = JSON.parse(document.body.getAttribute('data-boot'));
	var $ = function (id) { return document.getElementById(id); };
	var STATUS = { approval: 'waiting for approval', reserved: 'reserved', out: 'out', returned: 'returned', service: 'in service' };
	var MAX_FREE = 56, DAY = 864e5, WD = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'], MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
	var from = monday(boot.today), days = boot.days, data = null, free = null, freeIds = {}, sel = null, asked = 0;

	if (document.documentElement.getAttribute('data-theme') === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches) document.documentElement.setAttribute('data-bs-theme', 'dark');

	// dates are plain days (YYYY-MM-DD), counted in UTC – no time zone, no summer time
	function num(iso) { return Date.parse(iso + 'T00:00:00Z') / DAY; }
	function iso(n) { return new Date(n * DAY).toISOString().slice(0, 10); }
	function add(d, n) { return iso(num(d) + n); }
	function monday(d) { return add(d, -((new Date(num(d) * DAY).getUTCDay() + 6) % 7)); }
	function show(d) { return d.slice(8) + '.' + d.slice(5, 7) + '.' + d.slice(0, 4); }
	function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined) e.textContent = text; return e; }
	function link(tpl, id) { return tpl.replace('r=ID', 'r=' + encodeURIComponent(id)); }

	function load() {
		var n = ++asked;
		unpick();
		NuPage.fetch(boot.data + '&from=' + from + '&days=' + days).then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.message || j.error || r.status); return j; }); })
			.then(function (j) { if (n !== asked) return; data = j; $('error').hidden = true; searchFree(); categories(); draw(); })
			.catch(function (e) { if (n !== asked) return; $('error').textContent = 'The board could not be loaded: ' + e.message; $('error').hidden = false; });
	}
	function categories() {
		var s = $('category'), v = s.value, seen = {};
		while (s.options.length > 1) s.remove(1);
		data.machines.forEach(function (m) { if (m.category && !seen[m.category]) { seen[m.category] = true; s.appendChild(new Option(m.category, m.category)); } });
		s.value = seen[v] ? v : '';
	}
	function dayCells(withText) {
		var box = el('div', 'days');
		for (var i = 0; i < data.days; i++) {
			var d = new Date((num(data.from) + i) * DAY), w = d.getUTCDay(), c = el('span', (w === 0 || w === 6 ? 'we ' : '') + (iso(num(data.from) + i) === data.today ? 'td' : ''));
			if (withText) { c.appendChild(el('div', '', WD[w])); c.appendChild(el('div', '', String(d.getUTCDate()))); c.title = show(iso(num(data.from) + i)); }
			box.appendChild(c);
		}
		return box;
	}
	function barsOf(id) { return data.bars.filter(function (b) { return b.machine === id; }); }
	function isFree(id, a, b) { return barsOf(id).every(function (x) { return x.status === 'returned' || x.end < a || x.from > b; }); }

	// "Who is free?" stays the answer for its days when the board shows other weeks: the contracts of those days are not loaded then
	function searchFree() {
		if (!free || num(free[0]) < num(data.from) || num(free[1]) > num(data.from) + data.days - 1) return;
		freeIds = {};
		data.machines.forEach(function (m) { if (isFree(m.id, free[0], free[1])) freeIds[m.id] = true; });
	}

	function draw() {
		var head = $('board').tHead, body = $('board').tBodies[0], foot = $('board').tFoot, a = num(data.from), cat = $('category').value, br = $('branch') ? $('branch').value : '', q = $('search').value.trim().toLowerCase();
		var last = add(data.from, data.days - 1), f = data.from;
		$('period').textContent = +f.slice(8) + ' ' + MON[f.slice(5, 7) - 1] + (f.slice(0, 4) !== last.slice(0, 4) ? ' ' + f.slice(0, 4) : '') + ' – ' + +last.slice(8) + ' ' + MON[last.slice(5, 7) - 1] + ' ' + last.slice(0, 4);
		[head, body, foot].forEach(function (x) { x.textContent = ''; });
		$('board').classList.toggle('can', boot.add);
		var r = head.insertRow(), th = el('th', 'name', 'Machine'), td = el('th');
		th.scope = 'col'; td.scope = 'col'; td.appendChild(dayCells(true)); r.appendChild(th); r.appendChild(td);
		var list = data.machines.filter(function (m) {
			if (cat && m.category !== cat || br && m.branch !== br) return false;
			if (q && (m.number + ' ' + m.name).toLowerCase().indexOf(q) < 0 && !barsOf(m.id).some(function (b) { return (b.customer + ' ' + b.number).toLowerCase().indexOf(q) >= 0; })) return false;
			return !free || freeIds[m.id];
		});
		var group = null;
		list.forEach(function (m) {
			if (m.category !== group) { group = m.category; var g = body.insertRow(); g.className = 'cat'; var gh = el('th'); gh.appendChild(el('span', '', group || 'Without category')); gh.colSpan = 2; gh.scope = 'colgroup'; g.appendChild(gh); }
			body.appendChild(row(m, a));
		});
		if (!list.length) { var e = body.insertRow().insertCell(); e.colSpan = 2; e.className = 'none'; e.textContent = free ? 'No machine is free in this period.' : 'No machines found.'; }
		// how many of the shown machines are free on each day
		r = foot.insertRow(); th = el('th', 'name', 'Free machines'); th.scope = 'row'; r.appendChild(th); td = r.insertCell();
		var box = dayCells(false);
		Array.prototype.forEach.call(box.children, function (c, i) { var d = iso(a + i); c.textContent = String(list.filter(function (m) { return isFree(m.id, d, d); }).length); });
		td.appendChild(box);
		$('count').textContent = free ? list.length + (list.length === 1 ? ' machine is free' : ' machines are free') + ' from ' + show(free[0]) + ' to ' + show(free[1]) : '';
		$('freeOff').hidden = !free;
	}
	function row(m, a) {
		var tr = el('tr'), th = el('th', 'name'), td = el('td'), track = el('div', 'track'), t, s = el('span', 's');
		th.scope = 'row'; tr.setAttribute('data-id', m.id);
		t = boot.machine ? el('a', 't', m.number + ' ' + m.name) : el('span', 't', m.number + ' ' + m.name);
		if (boot.machine) { t.href = link(boot.machine, m.id); t.target = '_top'; }
		t.title = m.number + ' ' + m.name;
		s.appendChild(el('span', '', m.branch));
		if (free && boot.add) {
			var b = el('a', 'btn btn-sm btn-primary py-0', 'Reserve'); b.href = contractUrl(m.id, free[0], free[1]); b.target = '_top';
			b.setAttribute('aria-label', 'Reserve ' + m.number + ' ' + m.name); s.appendChild(b);
		} else s.appendChild(el('span', '', Number(m.rate).toFixed(2)));
		th.appendChild(t); th.appendChild(s);
		var back = dayCells(false); back.setAttribute('aria-hidden', 'true'); track.appendChild(back);
		barsOf(m.id).forEach(function (b) {
			var x = Math.max(0, num(b.from) - a), y = Math.min(data.days - 1, num(b.end) - a);
			if (y < 0 || x > data.days - 1) return;
			var text = b.status === 'service' ? 'In service' : b.number + (b.customer ? ' ' + b.customer : '');
			var tip = (b.status === 'service' ? 'In service' : 'Contract ' + text + ', ' + (b.late ? 'not back in time' : STATUS[b.status])) + ', ' + show(b.from) + ' – ' + show(b.to);
			var i = el(b.id ? 'a' : 'span', 'item ' + (b.late ? 'late' : b.status) + (num(b.from) < a ? ' cutL' : '') + (num(b.end) > a + data.days - 1 ? ' cutR' : ''), text);
			if (b.id) { i.href = link(boot.contract, b.id); i.target = '_top'; i.setAttribute('aria-label', tip); }
			i.title = tip;
			i.style.left = 'calc(' + x / data.days * 100 + '% + 1px)'; i.style.width = 'calc(' + (y - x + 1) / data.days * 100 + '% - 2px)';
			track.appendChild(i);
		});
		if (boot.add) picker(track, m, a);
		td.appendChild(track); tr.appendChild(th); tr.appendChild(td);
		return tr;
	}

	// ---------------------------------------------------------------- choosing free days: drag with the mouse, two taps on a phone
	function contractUrl(machine, d1, d2) {
		return link(boot.contract, '-1') + '&nv=' + encodeURIComponent(JSON.stringify({ con_start: d1, con_end: d2 })) + '&rnt_machine=' + encodeURIComponent(machine);
	}
	function picker(track, m, a) {
		var at = function (e) { var r = track.getBoundingClientRect(); return Math.max(0, Math.min(data.days - 1, Math.floor((e.clientX - r.left) / r.width * data.days))); };
		var start = null;
		track.addEventListener('pointerdown', function (e) {
			if (e.pointerType !== 'mouse' || e.button !== 0 || e.target.closest('.item')) return;
			start = at(e); track.setPointerCapture(e.pointerId); choose(track, m, a, start, start); e.preventDefault();
		});
		track.addEventListener('pointermove', function (e) { if (start !== null) choose(track, m, a, start, at(e)); });
		['pointerup', 'pointercancel'].forEach(function (n) { track.addEventListener(n, function () { start = null; }); });
		track.addEventListener('click', function (e) {
			if (e.pointerType === 'mouse' || e.pointerType === undefined || e.target.closest('.item')) return;
			var i = at(e);
			choose(track, m, a, sel && sel.m === m && sel.d1 === sel.d2 ? num(sel.d1) - a : i, i);
		});
	}
	function choose(track, m, a, i, j) {
		var ok = function (k) { var d = iso(a + k); return d >= data.today && isFree(m.id, d, d); }, k = i, step = j >= i ? 1 : -1;
		if (!ok(i)) { unpick(); return; }
		while (k !== j && ok(k + step)) k += step;                      // the selection ends before the next contract
		unpick();
		var x = Math.min(i, k), y = Math.max(i, k), box = el('div', 'sel');
		box.style.left = x / data.days * 100 + '%'; box.style.width = (y - x + 1) / data.days * 100 + '%';
		track.appendChild(box);
		sel = { m: m, d1: iso(a + x), d2: iso(a + y), box: box };
		$('pickText').textContent = m.number + ' ' + m.name + ' · ' + show(sel.d1) + ' – ' + show(sel.d2) + ' · ' + (y - x + 1) + (x === y ? ' day' : ' days') + ' · ' + (m.rate * (y - x + 1)).toFixed(2);
		$('pickGo').href = contractUrl(m.id, sel.d1, sel.d2);
		$('pick').hidden = false;
	}
	function unpick() { if (sel) sel.box.remove(); sel = null; if ($('pick')) $('pick').hidden = true; }

	// ---------------------------------------------------------------- controls
	// the period of the page's settings may be another one than 2, 4 or 8 weeks: it gets an entry of its own
	if (!Array.prototype.some.call($('days').options, function (o) { return +o.value === days; })) {
		$('days').add(new Option(days % 7 ? days + ' days' : days / 7 + (days === 7 ? ' week' : ' weeks'), days), Array.prototype.filter.call($('days').options, function (o) { return +o.value > days; })[0] || null);
	}
	$('days').value = String(days);
	$('prev').addEventListener('click', function () { from = add(from, -7); load(); });
	$('next').addEventListener('click', function () { from = add(from, 7); load(); });
	$('now').addEventListener('click', function () { from = monday(boot.today); load(); });
	$('days').addEventListener('change', function () { days = +this.value; load(); });
	['category', 'branch'].forEach(function (i) { if ($(i)) $(i).addEventListener('change', function () { unpick(); draw(); }); });
	$('search').addEventListener('input', function () { if (data) { unpick(); draw(); } });
	$('freeFrom').min = $('freeTo').min = boot.today;
	$('freeFrom').addEventListener('change', function () { $('freeTo').min = this.value || boot.today; if ($('freeTo').value < this.value) $('freeTo').value = this.value; });
	['freeFrom', 'freeTo'].forEach(function (i) { $(i).addEventListener('input', function () { $('freeTo').setCustomValidity(''); }); });
	$('freeForm').addEventListener('submit', function (e) {
		e.preventDefault();
		var a = $('freeFrom').value, b = $('freeTo').value;
		if (b < a) b = $('freeTo').value = a;
		if (num(b) - num(a) >= MAX_FREE) {                               // the answer needs every day of the period on the board
			$('freeTo').setCustomValidity('At most ' + MAX_FREE + ' days (8 weeks): until ' + show(add(a, MAX_FREE - 1)) + ' at the latest. For a longer rental, look at the periods one after the other.');
			$('freeTo').reportValidity();
			return;
		}
		free = [a, b];
		from = monday(a); days = Math.max(days, num(b) - num(from) + 1);
		load();
	});
	$('freeOff').addEventListener('click', function () { free = null; days = +$('days').value; load(); });
	if ($('pickOff')) $('pickOff').addEventListener('click', unpick);
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') unpick(); });
	window.addEventListener('pageshow', function (e) { if (e.persisted) load(); });
	load();
})();
