<div class="frame">
    <header><h2><?= e($user['email']) ?></h2></header>
    <form class="sheet pad row" method="post" action="<?= e($url('/account')) ?>">
        <?= $token() ?>
        <label>Current password<input type="password" name="password" autocomplete="current-password" required></label>
        <label>New password, 12+ characters<input type="password" name="new_password" minlength="12" autocomplete="new-password" required></label>
        <button class="btn btn--accent">Change password</button>
    </form>
</div>
