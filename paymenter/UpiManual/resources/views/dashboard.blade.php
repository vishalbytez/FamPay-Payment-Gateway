<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ $bizName }} payments</title>
@include('upi-manual::partials.theme', ['accent' => $accent])
<style>
html, body { margin: 0; }
.dh.app { min-height: 100vh; display: grid; grid-template-columns: 216px 1fr; gap: 6px; padding: 6px; background: var(--surface); }
.dh .side { display: flex; flex-direction: column; gap: 12px; padding: 8px 6px; }
.dh .brand { display: flex; align-items: center; gap: 8px; font-size: 14px; padding: 0 6px; }
.dh .brand img { width: 20px; height: 20px; object-fit: contain; }
.dh .group { padding: 0 10px; color: var(--ink-3); font-size: 11px; }
.dh .nav { position: relative; display: flex; flex-direction: column; gap: 2px; }
.dh .nav button { position: relative; z-index: 1; height: 28px; padding: 0 10px; border: 0; background: none; color: var(--ink-2); font: inherit; text-align: left; border-radius: 7px; cursor: pointer; }
.dh .nav button[aria-current] { color: var(--ink); }
.dh .nav-pill { position: absolute; top: 0; left: 0; width: 100%; height: 28px; border-radius: 7px; background: var(--well); transition: transform 320ms var(--ease-slide), width 320ms var(--ease-slide); }
.dh .side .foot { margin-top: auto; display: grid; gap: 8px; }
.dh main { min-width: 0; border-radius: 10px; background: var(--ground); box-shadow: 0 0 0 .5px var(--line); overflow: hidden; }
.dh .top { position: relative; z-index: 1; display: flex; align-items: center; justify-content: space-between; height: 48px; padding: 0 24px; color: #fff; }
.dh .top .actions { display: flex; gap: 8px; }
.dh .hero { position: relative; margin-top: -48px; padding: 72px 24px 0; min-height: 250px; }
.dh .hero > .copy { position: relative; color: #fff; }
.dh .hero h1 { font-weight: 500; font-size: 12px; opacity: .8; }
.dh .hero .big { font-size: 56px; line-height: 1.05; letter-spacing: -.04em; overflow-wrap: anywhere; }
.dh .page { display: grid; gap: 16px; padding: 0 24px 32px; }
.dh section.view { display: grid; gap: 16px; }
.dh .head { padding-top: 72px; }
.dh .head h1 { font-size: 22px; line-height: 28px; letter-spacing: -.03em; font-weight: 500; }
.dh .head p { color: var(--ink-2); }
.dh .frame { min-width: 0; padding: 4px; border-radius: 14px; background: var(--surface); box-shadow: 0 0 0 .5px var(--line); }
.dh .frame > header { display: flex; align-items: center; justify-content: space-between; gap: 8px; min-height: 32px; padding: 0 10px; flex-wrap: wrap; }
.dh .frame > header h2 { font: inherit; }
.dh .frame > header span { color: var(--ink-3); }
.dh .sheet { border-radius: 10px; background: var(--ground); box-shadow: 0 0 0 .5px var(--line); overflow: auto; }
.dh .figures { display: grid; grid-template-columns: repeat(4, 1fr); }
.dh .figures > div { padding: 12px 14px; border-left: .5px solid var(--line); }
.dh .figures > div:first-child { border-left: 0; }
.dh .figures b { display: block; font-weight: 500; font-size: 22px; line-height: 28px; letter-spacing: -.03em; }
.dh .figures span, .dh .faint { color: var(--ink-3); }
.dh .figures small { display: block; font-size: 11px; color: var(--ink-3); }
.dh .chart { display: grid; grid-template-columns: repeat(14, 1fr); gap: 6px; height: 190px; padding: 16px 14px 8px; }
.dh .bar { display: flex; flex-direction: column; justify-content: flex-end; align-items: stretch; gap: 6px; min-width: 0; }
.dh .bar i { display: block; border-radius: 4px 4px 0 0; background: var(--ink); min-height: 2px; }
.dh .bar span { font-size: 10px; color: var(--ink-3); text-align: center; white-space: nowrap; overflow: hidden; }
.dh table { width: 100%; border-collapse: collapse; white-space: nowrap; }
.dh th, .dh td { height: 36px; padding: 0 12px; text-align: left; border-top: .5px solid var(--line); font-weight: 500; }
.dh th { border-top: 0; color: var(--ink-3); font-size: 11px; }
.dh tbody tr { cursor: pointer; }
.dh tbody tr:hover { background: var(--surface); }
.dh .num { text-align: right; }
.dh .empty { padding: 32px; text-align: center; color: var(--ink-3); }
.dh .tools { display: flex; gap: 8px; flex-wrap: wrap; }
.dh input[type=search] { height: 30px; width: 260px; max-width: 100%; padding: 0 10px; border: 0; border-radius: 7px; background: var(--well); color: inherit; font: inherit; }
.dh .seg { display: inline-flex; padding: 3px; border-radius: 9px; background: var(--well); }
.dh .seg button { height: 24px; padding: 0 10px; border: 0; border-radius: 6px; background: none; color: var(--ink-2); font: inherit; cursor: pointer; }
.dh .seg button[aria-pressed=true] { background: var(--raised); color: var(--ink); box-shadow: 0 0 0 .5px var(--edge), 0 1px 2px rgb(0 0 0 / .12); }
.dh .slots { display: grid; grid-template-columns: repeat(auto-fill, minmax(34px, 1fr)); gap: 4px; padding: 12px; }
.dh .slot { height: 28px; border-radius: 6px; background: var(--well); color: var(--ink-3); display: grid; place-items: center; font-size: 11px; }
.dh .slot.on { background: var(--accent-tint); color: var(--accent-ink); }
.dh .drawer { position: fixed; inset: 6px 6px 6px auto; z-index: 5; width: 340px; max-width: calc(100% - 12px); overflow: auto; padding: 16px; border-radius: 10px; background: var(--ground); box-shadow: 0 0 0 .5px var(--edge), 0 1px 2px rgb(0 0 0 / .2); display: flex; flex-direction: column; gap: 12px; }
.dh .drawer .amt { font-size: 22px; line-height: 28px; letter-spacing: -.03em; }
.dh .drawer dl { display: grid; grid-template-columns: auto 1fr; gap: 6px 16px; }
.dh .drawer dt { color: var(--ink-3); }
.dh .drawer dd { text-align: right; overflow-wrap: anywhere; }
@media (max-width: 960px) {
    .dh.app { grid-template-columns: 1fr; font-size: 15px; line-height: 22px; }
    .dh .side { min-width: 0; }
    .dh .nav { flex-direction: row; overflow-x: auto; }
    .dh .nav-pill { display: none; }
    .dh .nav button[aria-current] { background: var(--well); }
    .dh .group, .dh .side .foot .faint { display: none; }
    .dh .side .foot { margin: 0; }
    .dh .btn, .dh .nav button, .dh .seg button { min-height: 44px; }
    .dh input[type=search] { height: 44px; font-size: 16px; width: 100%; }
    .dh .figures { grid-template-columns: 1fr 1fr; }
    .dh .figures > div:nth-child(3) { border-left: 0; }
    .dh .figures > div:nth-child(n+3) { border-top: .5px solid var(--line); }
    .dh .top, .dh .page { padding-left: 14px; padding-right: 14px; }
    .dh .hero { padding-left: 14px; }
    .dh .hero .big { font-size: 40px; }
    .dh .chart { gap: 3px; padding-inline: 8px; }
    .dh .bar:nth-child(even) span { visibility: hidden; }
}
</style>
</head>
<body>
<div class="dh app" id="app">
    <aside class="side">
        <div class="brand">@if($logoUrl)<img src="{{ $logoUrl }}" alt="">@endif {{ $bizName }}</div>
        <div class="group">Payments</div>
        <nav class="nav" aria-label="Sections">
            <span class="nav-pill" aria-hidden="true"></span>
            <button type="button" data-go="home" aria-current="page">Home</button>
            <button type="button" data-go="transactions">Transactions</button>
            <button type="button" data-go="slots">Live slots</button>
        </nav>
        <div class="foot">
            <div class="faint">Times are in {{ config('app.timezone') }}.</div>
            <a class="btn" href="{{ $adminUrl }}">Back to admin</a>
        </div>
    </aside>

    <main>
        <div class="top">
            <span id="crumb">UPI gateway / Home</span>
            <div class="actions">
                <button type="button" class="btn" id="theme">Theme</button>
                <button type="button" class="btn" onclick="location.reload()">Refresh</button>
            </div>
        </div>

        <div class="hero">
            @include('upi-manual::partials.wave', ['h' => 250, 'solid' => 165])
            <div class="copy">
                <h1 id="hero-label">Collected today</h1>
                <div class="big" id="hero-value"></div>
            </div>
        </div>

        <div class="page">
            <section class="view" data-view="home">
                <div class="frame">
                    <header><h2>Overview</h2><span>last 30 days</span></header>
                    <div class="sheet figures">
                        <div><span>Collected</span><b id="f-month"></b><small id="f-month-n"></small></div>
                        <div><span>Success rate</span><b>{{ $stats['successRate'] === null ? '–' : $stats['successRate'].'%' }}</b><small>{{ $stats['expired'] }} expired</small></div>
                        <div><span>Open now</span><b>{{ $stats['liveCount'] }}</b><small id="f-live"></small></div>
                        <div><span>Average payment</span><b id="f-avg"></b><small>approved only</small></div>
                    </div>
                </div>
                <div class="frame">
                    <header><h2>Volume</h2><span>last 14 days</span></header>
                    <div class="sheet chart" id="chart" role="img" aria-label="Collected per day, last 14 days"></div>
                </div>
                <div class="frame">
                    <header><h2>Recent payments</h2><button type="button" class="btn" data-go="transactions">View all</button></header>
                    <div class="sheet" id="recent"></div>
                </div>
            </section>

            <section class="view" data-view="transactions" hidden>
                <div class="tools">
                    <input type="search" id="q" placeholder="Search invoice, customer, UTR, amount" aria-label="Search payments">
                    <div class="seg" id="seg">
                        <button type="button" data-f="all" aria-pressed="true">All</button>
                        <button type="button" data-f="approved" aria-pressed="false">Paid</button>
                        <button type="button" data-f="open" aria-pressed="false">Open</button>
                        <button type="button" data-f="expired" aria-pressed="false">Expired</button>
                    </div>
                    <button type="button" class="btn btn--accent" id="csv">Export CSV</button>
                </div>
                <div class="frame">
                    <header><h2>Transactions</h2><span id="count"></span></header>
                    <div class="sheet" id="all"></div>
                </div>
                <div class="faint">Shows the latest {{ $limit }} records.</div>
            </section>

            <section class="view" data-view="slots" hidden>
                <div id="slot-list" style="display:grid;gap:16px"></div>
            </section>
        </div>
    </main>

    <aside class="drawer arrive" id="drawer" hidden aria-label="Payment details"></aside>
</div>

<script>
(function () {
    var stats = @json($stats), days = @json($days), payments = @json($payments), slots = @json($slots);
    var app = document.getElementById('app');
    var $ = function (id) { return document.getElementById(id); };
    var inr = function (n) { return '₹' + Number(n).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    var labels = { approved: ['Paid', 'badge--green'], pending: ['Open', 'badge--accent'], pending_verification: ['Verifying', 'badge--accent'], expired: ['Expired', ''], rejected: ['Rejected', ''] };

    // Text only ever goes in through textContent: customer names are untrusted.
    function el(tag, cls, text) {
        var n = document.createElement(tag);
        if (cls) n.className = cls;
        if (text !== undefined && text !== null) n.textContent = text;
        return n;
    }
    function badge(s) { var l = labels[s] || [s, '']; return el('span', 'badge ' + l[1], l[0]); }

    $('hero-value').textContent = inr(stats.today);
    $('hero-label').textContent = 'Collected today, ' + stats.todayCount + (stats.todayCount === 1 ? ' payment' : ' payments');
    $('f-month').textContent = inr(stats.month);
    $('f-month-n').textContent = stats.monthCount + ' paid';
    $('f-live').textContent = inr(stats.liveAmount) + ' waiting';
    $('f-avg').textContent = stats.monthCount ? inr(stats.month / stats.monthCount) : '–';

    var max = Math.max.apply(null, days.map(function (d) { return d.total; })) || 1;
    days.forEach(function (d) {
        var col = el('div', 'bar'), bar = el('i');
        col.title = d.label + ': ' + inr(d.total) + ' (' + d.count + ')';
        bar.style.height = (d.total / max * 140) + 'px';
        col.append(bar, el('span', '', d.label));
        $('chart').append(col);
    });

    function table(target, rows) {
        target.textContent = '';
        if (!rows.length) return target.append(el('div', 'empty', 'Payments will appear here.'));
        var t = el('table'), head = el('tr');
        ['Invoice', 'Customer', 'Status', 'Created', 'Amount'].forEach(function (h) { head.append(el('th', h === 'Amount' ? 'num' : '', h)); });
        var thead = el('thead'), body = el('tbody');
        thead.append(head);
        rows.forEach(function (p) {
            var tr = el('tr'), status = el('td');
            tr.tabIndex = 0;
            status.append(badge(p.status));
            tr.append(el('td', '', '#' + p.invoice), el('td', '', p.customer), status, el('td', 'faint', p.created), el('td', 'num', inr(p.amount)));
            tr.onclick = function () { open(p); };
            tr.onkeydown = function (e) { if (e.key === 'Enter') open(p); };
            body.append(tr);
        });
        t.append(thead, body);
        target.append(t);
    }

    var filter = 'all';
    function filtered() {
        var q = $('q').value.trim().toLowerCase();
        return payments.filter(function (p) {
            var open = p.status === 'pending' || p.status === 'pending_verification';
            if (filter === 'open' && !open) return false;
            if ((filter === 'approved' || filter === 'expired') && p.status !== filter) return false;
            return !q || [p.invoice, p.customer, p.email, p.utr, p.amount.toFixed(2)].join(' ').toLowerCase().indexOf(q) > -1;
        });
    }
    function render() {
        var rows = filtered();
        table($('all'), rows);
        $('count').textContent = rows.length + (rows.length === 1 ? ' record' : ' records');
    }
    table($('recent'), payments.slice(0, 6));
    render();
    $('q').oninput = render;
    $('seg').onclick = function (e) {
        var b = e.target.closest('button');
        if (!b) return;
        filter = b.dataset.f;
        this.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
        render();
    };

    $('csv').onclick = function () {
        var cell = function (v) {
            v = String(v === null ? '' : v);
            if (/^[=+\-@\t\r]/.test(v)) v = "'" + v; // stop spreadsheet formulas
            return '"' + v.replace(/"/g, '""') + '"';
        };
        var keys = ['invoice', 'customer', 'email', 'amount', 'status', 'utr', 'created', 'updated'];
        var csv = [keys.join(',')].concat(filtered().map(function (p) { return keys.map(function (k) { return cell(p[k]); }).join(','); })).join('\r\n');
        var a = el('a');
        a.href = URL.createObjectURL(new Blob(['\ufeff' + csv], { type: 'text/csv' }));
        a.download = 'upi-payments.csv';
        a.click();
        URL.revokeObjectURL(a.href);
    };

    var drawer = $('drawer');
    function open(p) {
        drawer.textContent = '';
        var close = el('button', 'btn', 'Close');
        close.onclick = function () { drawer.hidden = true; };
        var top = el('div'); top.append(badge(p.status));
        var dl = el('dl');
        [['Invoice', '#' + p.invoice], ['Customer', p.customer], ['Email', p.email || '–'], ['Invoice amount', inr(p.base)], ['Paise slot', p.offset], ['UTR', p.utr || '–'], ['IP address', p.ip], ['Created', p.created], ['Updated', p.updated]]
            .forEach(function (r) { dl.append(el('dt', '', r[0]), el('dd', '', r[1])); });
        drawer.append(top, el('div', 'amt', inr(p.amount)), dl);
        if (p.url) { var a = el('a', 'btn', 'Open invoice'); a.href = p.url; drawer.append(a); }
        drawer.append(close);
        drawer.hidden = false;
        close.focus();
    }
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') drawer.hidden = true; });

    var bases = Object.keys(slots);
    if (!bases.length) {
        var f = el('div', 'frame'); f.append(el('div', 'sheet empty', 'No open slots right now.'));
        $('slot-list').append(f);
    }
    bases.forEach(function (base) {
        var frame = el('div', 'frame'), head = el('header'), grid = el('div', 'sheet slots');
        head.append(el('h2', '', inr(base) + ' invoices'), el('span', '', slots[base].length + ' of 99 slots in use'));
        for (var i = 1; i <= 99; i++) grid.append(el('div', 'slot' + (slots[base].indexOf(i) > -1 ? ' on' : ''), String(i).padStart(2, '0')));
        frame.append(head, grid);
        $('slot-list').append(frame);
    });

    var names = { home: 'Home', transactions: 'Transactions', slots: 'Live slots' };
    var pill = app.querySelector('.nav-pill');
    function place() {
        var b = app.querySelector('.nav [aria-current]');
        pill.style.transform = 'translateY(' + b.offsetTop + 'px)';
    }
    function go(view) {
        app.querySelectorAll('section.view').forEach(function (s) { s.hidden = s.dataset.view !== view; if (!s.hidden) s.classList.add('arrive'); });
        app.querySelectorAll('.nav button').forEach(function (b) {
            if (b.dataset.go === view) b.setAttribute('aria-current', 'page'); else b.removeAttribute('aria-current');
        });
        $('crumb').textContent = 'UPI gateway / ' + names[view];
        drawer.hidden = true;
        place();
    }
    app.addEventListener('click', function (e) { var b = e.target.closest('[data-go]'); if (b) go(b.dataset.go); });
    place();

    var dark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    try { var saved = localStorage.getItem('upi-theme'); if (saved) dark = saved === 'dark'; } catch (e) {}
    app.classList.toggle('dark', dark);
    $('theme').onclick = function () {
        dark = !dark;
        app.classList.toggle('dark', dark);
        try { localStorage.setItem('upi-theme', dark ? 'dark' : 'light'); } catch (e) {}
    };
})();
</script>
</body>
</html>
