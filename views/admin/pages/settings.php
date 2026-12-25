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
                <?php foreach ($fields as $name => [$label, $help]): $secret = $name === 'gmail_app_password'; ?>
                    <label><?= e($label) ?>
                        <input name="<?= e($name) ?>" type="<?= $secret ? 'password' : 'text' ?>" value="<?= $secret ? '' : e($config[$name]) ?>"<?= $secret ? ' autocomplete="new-password"' : '' ?>>
                        <small class="faint"><?= e($help) ?></small>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
    <div class="row">
        <label>Your password, needed for payment, mailbox and verification changes<input type="password" name="password" autocomplete="current-password"></label>
        <button class="btn btn--accent">Save settings</button>
    </div>
    <p class="faint">A blank field keeps its current value. The admin password, API key, webhook secret and database stay in config.php.</p>
</form>
