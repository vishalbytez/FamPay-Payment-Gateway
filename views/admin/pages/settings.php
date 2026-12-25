<?php
$groups = [];
foreach (UpiGateway\Settings::FIELDS as $name => [$group, $label, $help]) {
    $groups[$group][$name] = [$label, $help];
}
?>
<form method="post" action="<?= e($url('/settings')) ?>" style="display: grid; gap: 16px">
    <?= $token() ?>
    <?php foreach ($groups as $group => $fields): ?>
        <div class="frame">
            <header><h2><?= e($group) ?></h2></header>
            <div class="sheet pad fields">
                <?php foreach ($fields as $name => [$label, $help]): $secret = in_array($name, UpiGateway\Settings::SECRETS, true); ?>
                    <label><?= e($label) ?>
                        <input name="<?= e($name) ?>" type="<?= $secret ? 'password' : 'text' ?>" value="<?= $secret ? '' : e($config[$name]) ?>"<?= $secret ? ' autocomplete="new-password"' : '' ?>>
                        <small class="faint"><?= e($help) ?></small>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
    <div class="frame">
        <header><h2>Notify me when</h2></header>
        <div class="sheet pad">
            <?php foreach (UpiGateway\Notifier::EVENTS as $event => $label): ?>
                <label style="display: flex; gap: 8px; align-items: center"><input type="checkbox" name="events[]" value="<?= e($event) ?>" style="width: 16px; height: 16px"<?= in_array($event, explode(',', $config['notify_events']), true) ? ' checked' : '' ?>><?= e($label) ?></label>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="row">
        <label>Your password, needed for payment, mailbox and verification changes<input type="password" name="password" autocomplete="current-password"></label>
        <button class="btn btn--accent">Save settings</button>
    </div>
    <p class="faint">A blank field keeps its current value. The admin password, API key, webhook secret and database stay in config.php.</p>
</form>
<form method="post" action="<?= e($url('/settings/test')) ?>"><?= $token() ?><button class="btn">Send test notification</button></form>
<div class="frame">
    <header><h2>Recent notifications</h2></header>
    <div class="sheet">
        <?php if (!$notices): ?><div class="empty">No notifications yet.</div><?php else: ?>
        <table><thead><tr><th>Time</th><th>Channel</th><th>Message</th><th>State</th></tr></thead><tbody>
            <?php foreach ($notices as $n): ?>
                <tr><td><?= e(date('d M, H:i', $n['created_at'])) ?></td><td><?= e(ucfirst($n['channel'])) ?></td><td class="wrap"><?= e($n['title']) ?><?php if ($n['error']): ?> <span class="faint">(<?= e($n['error']) ?>)</span><?php endif; ?></td>
                <td><span class="badge <?= $n['sent_at'] ? 'badge--green' : '' ?>"><?= $n['sent_at'] ? 'Sent' : ($n['due'] ? 'Waiting' : 'Failed') ?></span></td></tr>
            <?php endforeach; ?>
        </tbody></table><?php endif; ?>
    </div>
</div>
