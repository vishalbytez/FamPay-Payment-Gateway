<?php $link = $config['base_url'] . '/pay/' . $p['token']; $action = $url('/payments/' . $p['token']); ?>
<div class="two">
    <div class="frame">
        <header><h2><?= e($p['reference']) ?></h2><?= $badge($p) ?></header>
        <div class="sheet pad">
            <h1><?= e(money($p['amount_paise'])) ?></h1>
            <dl>
                <dt>Order amount</dt><dd><?= e(money($p['base_paise'])) ?></dd>
                <dt>Customer</dt><dd><?= e($p['customer'] ?: '–') ?></dd>
                <dt>UTR</dt><dd><?= e($p['utr'] ?: '–') ?></dd>
                <dt>Created</dt><dd><?= e(date('d M Y, H:i:s', $p['created_at'])) ?></dd>
                <dt>Updated</dt><dd><?= e(date('d M Y, H:i:s', $p['updated_at'])) ?></dd>
                <dt>Expires</dt><dd><?= e(date('d M Y, H:i:s', $p['expires_at'])) ?></dd>
                <dt>Payment ID</dt><dd><code><?= e($p['token']) ?></code></dd>
                <dt>Checkout link</dt><dd><a class="link" href="<?= e($link) ?>" target="_blank" rel="noopener"><?= e($link) ?></a></dd>
                <dt>Webhook URL</dt><dd><?= e($p['callback_url'] ?: '–') ?></dd>
            </dl>
        </div>
    </div>
    <div class="frame">
        <header><h2>Actions</h2></header>
        <div class="sheet pad">
            <?php if ($p['status'] !== 'paid' && $can('payments.approve')): ?>
                <p class="faint">Mark as paid only after you see the money in your UPI app.</p>
                <form class="row" method="post" action="<?= e($action . '/paid') ?>">
                    <?= $token() ?>
                    <label>UTR<input name="utr" minlength="6" maxlength="50" required></label>
                    <label>Your password<input type="password" name="password" autocomplete="current-password" required></label>
                    <button class="btn btn--accent">Mark as paid</button>
                </form>
            <?php endif; ?>
            <?php if ($p['status'] === 'pending' && $can('payments.manage')): ?>
                <form method="post" action="<?= e($action . '/cancel') ?>" onsubmit="return confirm('Cancel this payment?')"><?= $token() ?><button class="btn">Cancel payment</button></form>
            <?php endif; ?>
            <?php if ($p['status'] === 'paid' && $p['callback_url'] && $can('webhooks.resend')): ?>
                <form method="post" action="<?= e($action . '/webhook') ?>"><?= $token() ?><button class="btn">Send webhook again</button></form>
            <?php elseif ($p['status'] === 'paid' && !$p['callback_url']): ?>
                <p class="faint">Paid. There is no webhook for this payment.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<div class="frame">
    <header><h2>Webhook deliveries</h2></header>
    <div class="sheet">
        <?php if (!$hooks): ?><div class="empty">No deliveries yet.</div><?php else: ?>
        <table><thead><tr><th>Time</th><th>HTTP status</th><th>Result</th></tr></thead><tbody>
            <?php foreach ($hooks as $w): ?><tr><td><?= e(date('d M, H:i:s', $w['created_at'])) ?></td><td><?= e($w['status_code'] ?: 'no answer') ?></td><td><span class="badge <?= $w['ok'] ? 'badge--green' : '' ?>"><?= $w['ok'] ? 'Delivered' : 'Failed' ?></span></td></tr><?php endforeach; ?>
        </tbody></table><?php endif; ?>
    </div>
</div>
