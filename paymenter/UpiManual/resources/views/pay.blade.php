{{-- UPI Manual / FamPay checkout. Single script at the bottom; states: pay, paid, expired. --}}
@include('upi-manual::partials.theme', ['accent' => $accent])

@if(!empty($error_page))
<div class="dh upi-overlay">
    <div class="upi-card upi-state">
        <h2>Payment unavailable</h2>
        <p>{{ $slot_error }}</p>
        <button type="button" class="btn btn--accent upi-wide" onclick="window.location.reload()">Try again</button>
    </div>
</div>
@else
@php
    $bizName = $biz_name;
    $invoiceNum = $invoice->number ?? $invoice->id;
    $amount = $unique_amount;
@endphp
<div class="dh upi-overlay" id="upi-payment-overlay"
     data-expires-ts="{{ $expires_ts }}" data-minutes="{{ (int) $session_minutes }}"
     data-invoice-id="{{ $invoice->id }}" data-invoice-url="{{ $invoice_url }}">

    @if(session('success'))<div class="upi-flash">{{ session('success') }}</div>@endif
    @if(session('error') || $errors->any())<div class="upi-flash upi-flash--error">{{ session('error') ?? $errors->first() }}</div>@endif

    <div class="upi-card" role="dialog" aria-modal="true" aria-label="Pay with UPI">
        <header class="upi-head">
            @include('upi-manual::partials.wave', ['h' => 150, 'solid' => 96])
            <div class="upi-head-row">
                @if($logo_url)<img src="{{ $logo_url }}" alt="">@endif
                <div class="upi-grow">
                    <div class="upi-biz">{{ $bizName }}</div>
                    <div class="upi-dim">Invoice #{{ $invoiceNum }}</div>
                </div>
                <button type="button" class="btn upi-close" data-close aria-label="Close">&#10005;</button>
            </div>
            <div class="upi-amount">₹{{ $amount }}</div>
        </header>

        <div class="upi-body" data-view="pay">
            <div class="upi-status">
                <span>Pay exactly this amount, paise included.</span>
                <span class="badge badge--accent">Expires in&nbsp;<b data-timer>--:--</b></span>
            </div>

            <div class="upi-qr">
                <img src="{{ $qr_url }}" width="184" height="184" alt="UPI QR code for ₹{{ $amount }}" data-qr="{{ $upi_string }}" data-backup="{{ $qr_backup_url }}">
                <div data-qr-fallback hidden></div>
            </div>
            <div class="upi-center">Scan with GPay, PhonePe, Paytm or BHIM</div>

            <div class="upi-row">
                <div class="upi-grow">
                    <div class="upi-label">UPI ID</div>
                    <div class="upi-mono">{{ $upi_id }}</div>
                </div>
                <button type="button" class="btn" data-copy="{{ $upi_id }}">Copy ID</button>
            </div>
            <div class="upi-row">
                <div class="upi-grow">
                    <div class="upi-label">Amount</div>
                    <div class="upi-mono">₹{{ $amount }}</div>
                </div>
                <button type="button" class="btn" data-copy="{{ $amount }}">Copy amount</button>
            </div>

            <a href="{{ $upi_string }}" class="btn btn--accent upi-wide">Pay ₹{{ $amount }} in UPI app</a>
            <div class="upi-center">This window updates by itself once your payment is confirmed.</div>
        </div>

        <div class="upi-body upi-state arrive" data-view="paid" hidden>
            <span class="badge badge--green">Paid</span>
            <h2>Payment received</h2>
            <p>₹{{ $amount }} paid to {{ $bizName }} for invoice #{{ $invoiceNum }}.</p>
            <a class="btn btn--accent upi-wide" href="{{ $invoice_url }}?checkPayment">Go to invoice</a>
        </div>

        <div class="upi-body upi-state arrive" data-view="expired" hidden>
            <span class="badge">Expired</span>
            <h2>This session has expired</h2>
            <p>Do not pay the old QR code. If you already paid, contact support with your UTR number.</p>
            <button type="button" class="btn btn--accent upi-wide" onclick="window.location.reload()">Start a new payment</button>
            <a class="btn upi-wide" href="{{ $invoice_url }}">Back to invoice</a>
        </div>

        <footer class="upi-foot"><span>Secured by UPI</span></footer>
    </div>
</div>
@endif

<style>
.dh.upi-overlay { position: fixed; inset: 0; z-index: 999999; display: flex; flex-direction: column; align-items: center; justify-content: safe center; gap: 8px; padding: 16px; overflow-y: auto; background: rgb(0 0 0 / .55); }
.dh .upi-card { width: 380px; max-width: 100%; flex-shrink: 0; overflow: hidden; border-radius: 14px; background: var(--ground); box-shadow: 0 0 0 .5px var(--line), 0 1px 2px rgb(0 0 0 / .2); animation: dh-arrive 240ms var(--ease); }
.dh .upi-head { position: relative; min-height: 148px; padding: 14px 16px 0; color: #fff; }
.dh .upi-head-row, .dh .upi-amount { position: relative; }
.dh .upi-head-row { display: flex; align-items: center; gap: 10px; }
.dh .upi-head-row img { width: 30px; height: 30px; object-fit: contain; border-radius: 7px; background: #fff; }
.dh .upi-grow { flex: 1; min-width: 0; }
.dh .upi-biz { font-size: 14px; }
.dh .upi-dim { opacity: .8; font-size: 11px; line-height: 16px; }
.dh .upi-close { width: 28px; padding: 0; }
.dh .upi-amount { margin-top: 8px; font-size: 40px; line-height: 1.05; letter-spacing: -.04em; text-align: center; }
.dh .upi-body { display: flex; flex-direction: column; gap: 10px; padding: 8px 16px 16px; }
.dh .upi-status { display: flex; align-items: center; justify-content: space-between; gap: 8px; color: var(--ink-2); }
.dh .upi-status b { font-weight: 500; }
.dh .upi-status .badge { flex-shrink: 0; }
.dh .upi-qr { align-self: center; padding: 10px; border-radius: 10px; background: #fff; box-shadow: 0 0 0 .5px var(--edge); }
.dh .upi-qr img { display: block; }
.dh .upi-center { text-align: center; color: var(--ink-3); font-size: 11px; line-height: 16px; }
.dh .upi-row { display: flex; align-items: center; gap: 8px; padding: 6px 8px 6px 10px; border-radius: 7px; background: var(--well); }
.dh .upi-label { color: var(--ink-2); font-size: 11px; line-height: 16px; }
.dh .upi-mono { font-family: ui-monospace, monospace; overflow-wrap: anywhere; }
.dh .upi-wide { width: 100%; height: 34px; flex-shrink: 0; }
.dh .upi-state { align-items: center; text-align: center; padding: 16px; }
.dh .upi-card.upi-state { display: flex; flex-direction: column; gap: 10px; padding: 24px; }
.dh .upi-state h2 { font-size: 16px; line-height: 24px; font-weight: 500; }
.dh .upi-state p { color: var(--ink-2); }
.dh .upi-foot { display: flex; justify-content: center; padding: 8px 16px; color: var(--ink-3); font-size: 11px; background: var(--surface); border-top: .5px solid var(--line); }
.dh .upi-flash { width: 380px; max-width: 100%; padding: 8px 12px; border-radius: 7px; background: var(--green-tint); color: var(--green-ink); }
.dh .upi-flash--error { background: #fef2f2; color: var(--red); }
@media (max-width: 768px), (pointer: coarse) {
    .dh.upi-overlay { font-size: 15px; line-height: 22px; }
    .dh.upi-overlay .btn { min-height: 44px; }
    .dh.upi-overlay .upi-close { width: 44px; }
}
</style>

@if(empty($error_page))
@script
<script>
(function () {
    var el = document.getElementById('upi-payment-overlay');
    if (!el || el.dataset.ready) return;
    el.dataset.ready = '1';

    var id = el.dataset.invoiceId;
    var url = el.dataset.invoiceUrl;
    var total = (parseInt(el.dataset.minutes, 10) || 7) * 60;
    var left = Math.floor(parseInt(el.dataset.expiresTs, 10) - Date.now() / 1000);
    // A badly set device clock falls back to the full session length.
    var deadline = Date.now() + (left > 5 && left <= 1800 ? left : total) * 1000;
    var tick, poll;

    function find(s) { return el.querySelector(s); }
    function stop() { clearInterval(tick); clearInterval(poll); }
    function show(view) {
        el.querySelectorAll('[data-view]').forEach(function (n) { n.hidden = n.dataset.view !== view; });
    }
    function close() {
        stop();
        el.style.display = 'none';
        var exit = document.querySelector('button[wire\\:click="exitPay"]');
        if (exit) { exit.removeAttribute('wire:confirm'); exit.click(); }
        setTimeout(function () { window.location.href = url; }, 120);
    }
    function clock() {
        var s = Math.max(0, Math.round((deadline - Date.now()) / 1000));
        find('[data-timer]').textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
        if (s === 0) { stop(); show('expired'); }
    }

    el.addEventListener('click', function (e) {
        if (e.target === el || e.target.closest('[data-close]')) return close();
        var btn = e.target.closest('[data-copy]');
        if (!btn) return;
        var old = btn.textContent;
        btn.textContent = 'Copied';
        setTimeout(function () { btn.textContent = old; }, 1600);
        if (navigator.clipboard) return navigator.clipboard.writeText(btn.dataset.copy).catch(function () { btn.textContent = 'Copy failed'; });
        var t = document.createElement('input');
        t.value = btn.dataset.copy;
        el.appendChild(t); t.select(); document.execCommand('copy'); t.remove();
    });
    document.addEventListener('keydown', function esc(e) {
        if (!el.isConnected) return document.removeEventListener('keydown', esc);
        if (e.key === 'Escape' && el.style.display !== 'none') close();
    });

    // QR: main service, then a backup service, then drawn in the browser.
    var img = find('[data-qr]');
    function qrFail() {
        var text = img.dataset.qr;
        if (!img.dataset.retry) {
            img.dataset.retry = '1';
            img.src = img.dataset.backup;
            return;
        }
        img.hidden = true;
        var box = find('[data-qr-fallback]');
        box.hidden = false;
        var s = document.createElement('script');
        s.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js';
        s.onload = function () { new QRCode(box, { text: text, width: 184, height: 184 }); };
        document.head.appendChild(s);
    }
    img.addEventListener('error', qrFail);
    if (img.complete && !img.naturalWidth) qrFail();

    tick = setInterval(clock, 1000);
    clock();
    poll = setInterval(function () {
        if (!el.isConnected) return stop();
        fetch(@js(url('/upi-manual/status')) + '/' + id, { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d || !d.paid) return;
                stop();
                show('paid');
                setTimeout(function () { window.location.href = url + '?checkPayment'; }, 2600);
            })
            .catch(function () {});
    }, 2500);
})();
</script>
@endscript
@endif
