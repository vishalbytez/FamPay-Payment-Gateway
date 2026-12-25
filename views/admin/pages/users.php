<?php use UpiGateway\Access; ?>
<div class="frame">
    <header><h2>Add a user</h2></header>
    <form class="sheet pad" method="post" action="<?= e($url('/users/save')) ?>">
        <?= $token() ?>
        <div class="fields">
            <label>Name<input name="name" maxlength="100" required></label>
            <label>Email<input type="email" name="email" maxlength="190" autocomplete="off" required></label>
            <label>Role<select name="role"><?php foreach (Access::ROLES as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
            <label>Their password, 12+ characters<input type="password" name="new_password" minlength="12" autocomplete="new-password" required></label>
            <label>Your password<input type="password" name="password" autocomplete="current-password" required></label>
        </div>
        <div><button class="btn btn--accent">Add user</button></div>
    </form>
</div>
<div class="frame">
    <header><h2>Users</h2><span class="faint">each change asks for your password</span></header>
    <div class="sheet">
        <table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>State</th><th>Last sign-in</th><th></th></tr></thead><tbody>
            <tr><td>Owner</td><td>password in config.php</td><td>Owner</td><td><span class="badge badge--green">Active</span></td><td>–</td><td></td></tr>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e(Access::ROLES[$u['role']] ?? $u['role']) ?></td>
                    <td><span class="badge <?= $u['active'] ? 'badge--green' : '' ?>"><?= $u['active'] ? 'Active' : 'Off' ?></span></td>
                    <td><?= e($u['login_at'] ? date('d M, H:i', $u['login_at']) : 'never') ?></td>
                    <td><details><summary class="btn">Manage</summary>
                        <form class="pad" method="post" action="<?= e($url("/users/{$u['id']}/role")) ?>">
                            <?= $token() ?>
                            <label>Role<select name="role"><?php foreach (Access::ROLES as $value => $label): ?><option value="<?= e($value) ?>"<?= $value === $u['role'] ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
                            <label>New password<input type="password" name="new_password" autocomplete="new-password"></label>
                            <label>Your password<input type="password" name="password" autocomplete="current-password" required></label>
                            <div class="row">
                                <button class="btn">Save role</button>
                                <button class="btn" formaction="<?= e($url("/users/{$u['id']}/reset")) ?>">Set new password</button>
                                <button class="btn" formaction="<?= e($url("/users/{$u['id']}/toggle")) ?>"><?= $u['active'] ? 'Turn off' : 'Turn on' ?></button>
                                <button class="btn" formaction="<?= e($url("/users/{$u['id']}/delete")) ?>">Delete</button>
                            </div>
                        </form>
                    </details></td>
                </tr>
            <?php endforeach; ?>
        </tbody></table>
    </div>
</div>
<div class="frame">
    <header><h2>What each role can do</h2></header>
    <div class="sheet pad">
        <dl>
            <dt>Owner</dt><dd>Everything, including settings, users, marking payments as paid and the activity log.</dd>
            <dt>Staff</dt><dd>See payments, create and cancel payment links, export CSV, resend webhooks, manage services.</dd>
            <dt>Developer</dt><dd>See payments, manage API keys, test and resend webhooks, test the mailbox connection.</dd>
        </dl>
    </div>
</div>
