<?php if ($newKey): ?><div class="flash">Copy this key now. It is not shown again: <code><?= e($newKey) ?></code></div><?php endif; ?>
<div class="frame">
    <header><h2>API keys</h2></header>
    <div class="sheet">
        <form class="pad row" method="post" action="<?= e($url('/developers/keys')) ?>"><?= $token() ?><label>Key name<input name="name" maxlength="100" placeholder="My website" required></label><button class="btn btn--accent">Create key</button></form>
        <table><thead><tr><th>Name</th><th>Key</th><th>Created</th><th>Last used</th><th></th></tr></thead><tbody>
            <tr><td>Main key</td><td>set in config.php</td><td>–</td><td>–</td><td></td></tr>
            <?php foreach ($keys as $k): ?>
                <tr><td><?= e($k['name']) ?></td><td><code>…<?= e($k['hint']) ?></code></td><td><?= e(date('d M Y', $k['created_at'])) ?></td><td><?= e($k['used_at'] ? date('d M, H:i', $k['used_at']) : 'never') ?></td>
                <td><?php if ($k['revoked_at']): ?><span class="badge">Revoked</span><?php else: ?><form method="post" action="<?= e($url("/developers/keys/{$k['id']}/revoke")) ?>" onsubmit="return confirm('Revoke this key? Apps using it stop working.')"><?= $token() ?><button class="btn">Revoke</button></form><?php endif; ?></td></tr>
            <?php endforeach; ?>
        </tbody></table>
    </div>
</div>
<div class="frame">
    <header><h2>Quick start</h2></header>
    <div class="sheet"><pre>curl -X POST <?= e($config['base_url']) ?>/api/payments \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -d '{"amount": 499, "reference": "ORDER-7"}'

GET  /api/payments                 list (status, reference, limit, offset)
GET  /api/payments/{id}            one payment
POST /api/payments/{id}/cancel     cancel a pending payment
GET  /api/health                   is the worker running?</pre></div>
</div>
<div class="frame">
    <header><h2>Test your webhook address</h2><span class="faint">sends a signed ping event</span></header>
    <form class="sheet pad row" method="post" action="<?= e($url('/developers/webhook-test')) ?>"><?= $token() ?><label>URL<input type="url" name="url" size="40" placeholder="https://shop.example.com/upi-webhook" required></label><button class="btn">Send ping</button></form>
</div>
<div class="frame">
    <header><h2>Recent webhook deliveries</h2></header>
    <div class="sheet">
        <?php if (!$hooks): ?><div class="empty">No deliveries yet.</div><?php else: ?>
        <table><thead><tr><th>Time</th><th>Payment</th><th>HTTP status</th><th>Result</th></tr></thead><tbody>
            <?php foreach ($hooks as $w): ?><tr><td><?= e(date('d M, H:i:s', $w['created_at'])) ?></td><td><a class="link" href="<?= e($url('/payments/' . $w['token'])) ?>"><?= e($w['reference']) ?></a></td><td><?= e($w['status_code'] ?: 'no answer') ?></td><td><span class="badge <?= $w['ok'] ? 'badge--green' : '' ?>"><?= $w['ok'] ? 'Delivered' : 'Failed' ?></span></td></tr><?php endforeach; ?>
        </tbody></table><?php endif; ?>
    </div>
</div>
