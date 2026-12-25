<div class="two">
    <div class="frame">
        <header><h2>Worker and mailbox</h2><span class="badge <?= $lastRun > time() - 180 && !$lastErr ? 'badge--green' : '' ?>"><?= $lastRun > time() - 180 && !$lastErr ? 'Running' : 'Not working' ?></span></header>
        <div class="sheet pad">
            <dl>
                <dt>Last run</dt><dd><?= e($lastRun ? date('d M, H:i:s', $lastRun) : 'never') ?></dd>
                <dt>Last error</dt><dd><?= e($lastErr ?: 'none') ?></dd>
                <dt>Mailbox</dt><dd><?= e($config['notify_gmail'] ?: 'not set') ?></dd>
            </dl>
            <?php if ($can('developers')): ?><form method="post" action="<?= e($url('/verification/connection')) ?>"><?= $token() ?><button class="btn">Test mailbox connection</button></form><?php endif; ?>
        </div>
    </div>
    <div class="frame">
        <header><h2>An alert is accepted only if</h2></header>
        <div class="sheet pad">
            <dl>
                <dt>From is</dt><dd><?= e($config['alert_sender']) ?></dd>
                <dt>To is</dt><dd><?= e($config['alert_recipient'] ?: 'not set') ?></dd>
                <dt>Checked by</dt><dd><?= e($config['auth_server']) ?></dd>
                <dt>DKIM passes for</dt><dd><?= e($config['dkim_domain']) ?></dd>
                <dt>Amount</dt><dd>matches one open payment</dd>
                <dt>Time</dt><dd>inside the payment session</dd>
                <dt>UTR</dt><dd>never used before</dd>
            </dl>
        </div>
    </div>
</div>
<div class="frame">
    <header><h2>Email tester</h2><span class="faint">dry run, approves nothing</span></header>
    <form class="sheet pad" method="post" action="<?= e($url('/verification/test')) ?>">
        <?= $token() ?>
        <?php if ($test): ?><div class="flash<?= $test[0] ? '' : ' flash--bad' ?>"><?= e($test[1]) ?></div><?php endif; ?>
        <label>Email headers (in Gmail: Show original)<textarea name="headers" required></textarea></label>
        <label>Email text<textarea name="body" required></textarea></label>
        <div><button class="btn btn--accent">Check this email</button></div>
    </form>
</div>
<div class="frame">
    <header><h2>Alert log</h2><span class="faint">last 50</span></header>
    <div class="sheet">
        <?php if (!$log): ?><div class="empty">Alerts the worker reads will appear here.</div><?php else: ?>
        <table><thead><tr><th>Time</th><th>Result</th><th>Details</th><th>UTR</th><th class="num">Amount</th></tr></thead><tbody>
            <?php foreach ($log as $a): ?>
                <tr><td><?= e(date('d M, H:i', $a['created_at'])) ?></td><td><span class="badge <?= $a['result'] === 'paid' ? 'badge--green' : '' ?>"><?= $a['result'] === 'paid' ? 'Accepted' : 'Refused' ?></span></td><td class="wrap"><?= e($a['result'] === 'paid' ? 'Paid ' . $a['reference'] : $a['reason']) ?></td><td><?= e($a['utr'] ?: '–') ?></td><td class="num"><?= e($a['paise'] === null ? '–' : money($a['paise'])) ?></td></tr>
            <?php endforeach; ?>
        </tbody></table><?php endif; ?>
    </div>
</div>
