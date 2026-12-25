<?php

/** Admin panel. Expects $gateway, $config, $file, $path, $prefix and $method. */

use UpiGateway\Access;
use UpiGateway\Settings;

$url = fn (string $to = '') => $prefix . '/admin' . $to;
$go = function (string $to) use ($url): never {
    header('Location: ' . $url($to), true, 303);
    exit;
};
if ($path === '/dashboard') {
    $go('');
}

header("Content-Security-Policy: default-src 'self'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; img-src https: data:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
session_name('upi_admin');
session_set_cookie_params([
    'path'     => $prefix . '/',
    'secure'   => str_starts_with($config['base_url'], 'https://'),
    'httponly' => true,
    'samesite' => 'Strict',
]);
ini_set('session.use_strict_mode', '1');
session_start();

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$sub = substr($path, strlen('/admin')) ?: '';
$page = function (string $name, array $data = []) use ($config, $url, &$user, &$can): never {
    view('admin/layout', $data + [
    'page' => $name, 'config' => $config, 'url' => $url, 'user' => $user, 'can' => $can, 'csrf' => $_SESSION['csrf'] ?? '',
    'flash' => (function () {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return $flash;
    })(),
    ]);
};
$flash = function (string $message, bool $ok = true): void {
    $_SESSION['flash'] = [$message, $ok];
};

// Five wrong passwords from one address lock it out for 15 minutes.
$failFile = __DIR__ . '/../data/login-' . hash('sha256', $ip);
$password = function (string $given, string $hash) use ($config, $failFile, $gateway, $ip): ?string {
    $count = is_file($failFile) && filemtime($failFile) > time() - 900 ? (int) file_get_contents($failFile) : 0;
    if ($count >= 5) {
        return 'Too many attempts. Wait 15 minutes.';
    }
    // An empty hash means the owner, whose password is in config.php.
    $ok = $hash === '' ? hash_equals($config['dashboard_password'], $given) : password_verify($given, $hash);
    if (!$ok) {
        file_put_contents($failFile, (string) ($count + 1), LOCK_EX);
        $gateway->audit('password.failed', '', $ip);
        if ($count + 1 === 5) {
            UpiGateway\Notifier::queue($gateway, 'security', 'Sign-in locked after 5 wrong passwords', "IP address: {$ip}");
        }

        return 'Wrong password.';
    }
    @unlink($failFile);

    return null;
};

// Changing a password signs that account out everywhere.
$stampFor = fn (string $hash) => hash_hmac('sha256', $hash === '' ? $config['dashboard_password'] : $hash, $config['webhook_secret']);
$owner = ['id' => 0, 'name' => 'Owner', 'email' => '', 'role' => 'owner', 'password_hash' => ''];

$user = null;
if (isset($_SESSION['uid']) && ($_SESSION['seen'] ?? 0) > time() - 7200) {
    $found = $_SESSION['uid'] === 0 ? $owner : $gateway->one('SELECT * FROM users WHERE id = ? AND active = 1', [$_SESSION['uid']]);
    if ($found && hash_equals($stampFor($found['password_hash']), $_SESSION['auth'] ?? '')) {
        $user = $found;
    }
}

if (!$user) {
    $error = '';
    if ($method === 'POST' && $sub === '/login') {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        // A blank email is the owner.
        $found = $email === '' || $email === 'owner' ? $owner : $gateway->one('SELECT * FROM users WHERE email = ? AND active = 1', [$email]);
        // Check something even for unknown emails, so timing does not reveal who exists.
        $error = $password((string) ($_POST['password'] ?? ''), $found ? $found['password_hash'] : password_hash(random_bytes(8), PASSWORD_DEFAULT));
        $error = $error === 'Wrong password.' || (!$found && $error === null) ? 'Wrong email or password.' : $error;
        if ($error === null) {
            session_regenerate_id(true);
            $_SESSION = ['uid' => (int) $found['id'], 'auth' => $stampFor($found['password_hash']), 'seen' => time(), 'csrf' => bin2hex(random_bytes(24))];
            $gateway->actor = $found['name'];
            $gateway->run('UPDATE users SET login_at = ? WHERE id = ?', [time(), $found['id']]);
            $gateway->audit('login', '', $ip);
            $go('');
        }
    }
    http_response_code($error ? 401 : 200);
    view('admin/login', ['config' => $config, 'url' => $url, 'error' => $error]);
}
$gateway->actor = $user['name'];
$can = fn (string $permission) => Access::can($user['role'], $permission);
$need = function (string $permission) use ($can): void {
    if (!$can($permission)) {
        reply(403, ['error' => 'Your role does not allow this.']);
    }
};

// Every route needs a permission. Anything not listed here is owner only.
$route = match (true) {
    $sub === '' || $sub === '/payments' || preg_match('~^/payments/[a-f0-9]{32}$~', $sub) === 1 => 'view',
    str_starts_with($sub, '/verification') => $sub === '/verification/connection' ? 'developers' : 'view',
    $sub === '/payments.csv' => 'payments.export',
    $sub === '/payments/new' || str_ends_with($sub, '/cancel') && str_starts_with($sub, '/payments/') => 'payments.manage',
    str_ends_with($sub, '/webhook') => 'webhooks.resend',
    str_ends_with($sub, '/paid') => 'payments.approve',
    str_starts_with($sub, '/services') => 'services',
    str_starts_with($sub, '/developers') => 'developers',
    $sub === '/logout' || $sub === '/account' => 'view',
    default => 'settings',
};
$need($route);
$_SESSION['seen'] = time();

if ($method === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        reply(403, ['error' => 'The form expired. Go back and reload the page.']);
    }
    $post = fn (string $name) => trim(is_string($_POST[$name] ?? null) ? $_POST[$name] : '');

    if ($sub === '/logout') {
        $_SESSION = [];
        session_destroy();
        $go('');
    }

    if ($sub === '/payments/new') {
        try {
            $payment = $gateway->create(['amount' => $post('amount'), 'reference' => $post('reference'), 'customer' => $post('customer')]);
            $gateway->audit('payment.created', $payment['reference'], $ip);
            $flash('Payment link created. Copy it from this page.');
            $go('/payments/' . $payment['token']);
        } catch (InvalidArgumentException | RuntimeException $e) {
            $flash($e->getMessage(), false);
            $go('/payments');
        }
    }

    if (preg_match('~^/payments/([a-f0-9]{32})/(paid|cancel|webhook)$~', $sub, $m) && ($p = $gateway->find($m[1]))) {
        if ($m[2] === 'cancel') {
            $ok = $gateway->cancel($m[1]);
            $flash($ok ? 'Payment cancelled.' : 'Only a pending payment can be cancelled.', $ok);
        } elseif ($m[2] === 'paid') {
            // Marking money as received needs the password again.
            if ($error = $password($post('password'), $user['password_hash'])) {
                $flash($error, false);
                $go('/payments/' . $m[1]);
            }
            $result = $gateway->markPaid($m[1], $post('utr'));
            $ok = is_array($result);
            $flash($ok ? 'Marked as paid.' : $result, $ok);
            $gateway->sendWebhooks();
        } elseif ($p['status'] === 'paid' && $p['callback_url']) {
            $gateway->run('UPDATE payments SET webhook_due = ?, webhook_tries = 0 WHERE id = ?', [time(), $p['id']]);
            $gateway->sendWebhooks();
            $ok = true;
            $flash('Webhook sent. See the delivery log below.');
        } else {
            $ok = false;
            $flash('This payment has no webhook to send.', false);
        }
        if ($ok) {
            $gateway->audit('payment.' . $m[2], $p['reference'], $ip);
        }
        $go('/payments/' . $m[1]);
    }

    if ($sub === '/verification/connection') {
        try {
            new UpiGateway\ImapMailbox($config);
            $flash('Mailbox connection works.');
        } catch (RuntimeException $e) {
            $flash($e->getMessage(), false);
        }
        $go('/verification');
    }

    if ($sub === '/verification/test') {
        // A dry run: nothing is approved or stored.
        $result = UpiGateway\AlertParser::parse($post('headers') . "\n", $post('body'), $config);
        $_SESSION['test'] = is_string($result)
            ? [false, 'Refused: ' . $result . '.']
            : [true, 'This email would be accepted: ' . money($result['paise']) . ', UTR ' . ($result['utr'] ?? 'none') . '.'];
        $go('/verification');
    }

    if ($sub === '/services/save') {
        $name = $post('name');
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($post('slug') ?: $name)), '-');
        $price = $post('price');
        if ($name === '' || $slug === '' || strlen($slug) > 60 || ($price !== '' && (!is_numeric($price) || $price < 1 || $price > 100000))) {
            $flash('Enter a name, and a price from 1 to 100000 or leave it blank.', false);
        } elseif ($gateway->one('SELECT id FROM services WHERE slug = ?', [$slug])) {
            $flash('That link name is already used.', false);
        } else {
            $gateway->run(
                'INSERT INTO services (slug, name, description, price_paise, active, created_at) VALUES (?, ?, ?, ?, 1, ?)',
                [$slug, substr($name, 0, 100), substr($post('description'), 0, 500), (int) round((float) $price * 100), time()]
            );
            $gateway->audit('service.created', $slug, $ip);
            $flash('Service added.');
        }
        $go('/services');
    }

    if (preg_match('~^/services/(\d+)/(toggle|delete)$~', $sub, $m)) {
        $gateway->run($m[2] === 'delete' ? 'DELETE FROM services WHERE id = ?' : 'UPDATE services SET active = 1 - active WHERE id = ?', [$m[1]]);
        $gateway->audit('service.' . $m[2], $m[1], $ip);
        $go('/services');
    }

    if ($sub === '/developers/keys') {
        if ($post('name') === '') {
            $flash('Give the key a name.', false);
        } else {
            $_SESSION['new_key'] = $gateway->createApiKey($post('name'));
            $gateway->audit('apikey.created', $post('name'), $ip);
        }
        $go('/developers');
    }

    if (preg_match('~^/developers/keys/(\d+)/revoke$~', $sub, $m)) {
        $gateway->revokeApiKey((int) $m[1]);
        $gateway->audit('apikey.revoked', $m[1], $ip);
        $flash('Key revoked.');
        $go('/developers');
    }

    if ($sub === '/developers/webhook-test') {
        $target = $post('url');
        $code = $gateway->post($target, ['event' => 'ping', 'sent_at' => time()]);
        $flash($code ? "The address answered with HTTP {$code}." : 'No answer from that address.', $code >= 200 && $code < 300);
        $go('/developers');
    }

    if ($sub === '/settings') {
        $changes = [];
        $errors = [];
        $sensitive = false;
        foreach (Settings::FIELDS as $name => [, , , $needsPassword]) {
            $value = $post($name);
            $secret = in_array($name, Settings::SECRETS, true);
            // A blank field keeps what is there.
            $clear = $value === '' && in_array($name, Settings::CLEARABLE, true) && (string) $config[$name] !== '';
            if (!$clear && ($value === '' || (!$secret && $value === (string) $config[$name]))) {
                continue;
            }
            if (!$clear && ($error = Settings::check($name, $value))) {
                $errors[] = $error;
                continue;
            }
            $changes[$name] = $secret ? Settings::encrypt($value, $file) : $value;
            $sensitive = $sensitive || $needsPassword;
        }
        $events = implode(',', array_intersect(array_keys(UpiGateway\Notifier::EVENTS), (array) ($_POST['events'] ?? [])));
        if ($events !== $config['notify_events']) {
            $changes['notify_events'] = $events;
            $sensitive = true;
        }
        if (!$errors && $sensitive && ($error = $password($post('password'), $user['password_hash']))) {
            $errors[] = $error === 'Wrong password.' ? 'Enter your password to change payment, mailbox or verification settings.' : $error;
        }
        if ($errors) {
            $flash(implode(' ', $errors), false);
        } else {
            foreach ($changes as $name => $value) {
                $gateway->setSetting($name, $value);
            }
            if ($changes) {
                $gateway->audit('settings.changed', implode(', ', array_keys($changes)), $ip);
                // Queued with the old settings, so the previous address hears about it too.
                UpiGateway\Notifier::queue($gateway, 'security', 'Gateway settings changed', 'Changed: ' . implode(', ', array_keys($changes)) . "\nBy: {$user['name']}");
                UpiGateway\Notifier::flush($gateway);
            }
            $flash($changes ? 'Settings saved.' : 'Nothing changed.');
        }
        $go('/settings');
    }

    if ($sub === '/settings/test') {
        $results = [];
        $ok = true;
        foreach (['email' => $config['notify_email'], 'webhook' => $config['owner_webhook_url']] as $channel => $target) {
            if ($target === '') {
                continue;
            }
            try {
                UpiGateway\Notifier::deliver($gateway, $channel, 'test', 'Test notification', 'Notifications from your gateway work.');
                $results[] = "{$channel}: sent.";
            } catch (RuntimeException $e) {
                $ok = false;
                $results[] = "{$channel}: {$e->getMessage()}.";
            }
        }
        $flash($results ? implode(' ', $results) : 'Save an owner email or webhook URL first.', $ok && (bool) $results);
        $go('/settings');
    }

    // Users. Only the owner gets here.
    if ($sub === '/users/save') {
        $name = $post('name');
        $email = strtolower($post('email'));
        $role = $post('role');
        $new = (string) ($_POST['new_password'] ?? '');
        if ($error = $password($post('password'), $user['password_hash'])) {
            $flash($error, false);
        } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !isset(Access::ROLES[$role]) || strlen($new) < 12) {
            $flash('Enter a name, a valid email, a role and a password of 12 or more characters.', false);
        } elseif ($gateway->one('SELECT id FROM users WHERE email = ?', [$email])) {
            $flash('That email already has an account.', false);
        } else {
            $gateway->run('INSERT INTO users (name, email, password_hash, role, active, created_at) VALUES (?, ?, ?, ?, 1, ?)', [substr($name, 0, 100), $email, password_hash($new, PASSWORD_DEFAULT), $role, time()]);
            $gateway->audit('user.created', "{$email} ({$role})", $ip);
            UpiGateway\Notifier::queue($gateway, 'security', 'A user was added', "{$email} as {$role}");
            $flash('User added. Share the password with them safely.');
        }
        $go('/users');
    }

    if (preg_match('~^/users/(\d+)/(role|toggle|reset|delete)$~', $sub, $m) && ($target = $gateway->one('SELECT * FROM users WHERE id = ?', [$m[1]]))) {
        $new = (string) ($_POST['new_password'] ?? '');
        if ($error = $password($post('password'), $user['password_hash'])) {
            $flash($error, false);
        } elseif ($m[2] === 'role' && !isset(Access::ROLES[$post('role')])) {
            $flash('Choose a role.', false);
        } elseif ($m[2] === 'reset' && strlen($new) < 12) {
            $flash('The new password needs 12 or more characters.', false);
        } else {
            match ($m[2]) {
                'role' => $gateway->run('UPDATE users SET role = ? WHERE id = ?', [$post('role'), $m[1]]),
                'toggle' => $gateway->run('UPDATE users SET active = 1 - active WHERE id = ?', [$m[1]]),
                'reset' => $gateway->run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $m[1]]),
                'delete' => $gateway->run('DELETE FROM users WHERE id = ?', [$m[1]]),
            };
            $gateway->audit('user.' . $m[2], $target['email'], $ip);
            UpiGateway\Notifier::queue($gateway, 'security', 'A user was changed', "{$target['email']}: {$m[2]}");
            $flash('Saved.');
        }
        $go('/users');
    }

    if ($sub === '/account' && $user['id']) {
        $new = (string) ($_POST['new_password'] ?? '');
        if ($error = $password($post('password'), $user['password_hash'])) {
            $flash($error, false);
        } elseif (strlen($new) < 12) {
            $flash('The new password needs 12 or more characters.', false);
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $gateway->run('UPDATE users SET password_hash = ? WHERE id = ?', [$hash, $user['id']]);
            $_SESSION['auth'] = $stampFor($hash);
            $gateway->audit('password.changed', '', $ip);
            $flash('Password changed.');
        }
        $go('/account');
    }

    reply(404, ['error' => 'Not found']);
}

// Pages
$since = strtotime('-29 days midnight');

if ($sub === '') {
    $gateway->expire();
    $paid = $gateway->paidSince($since);
    $days = [];
    for ($i = 13; $i >= 0; $i--) {
        $day = date('Y-m-d', strtotime("-{$i} days"));
        $rows = array_filter($paid, fn ($p) => date('Y-m-d', $p['updated_at']) === $day);
        $days[] = ['label' => date('d M', strtotime($day)), 'total' => array_sum(array_column($rows, 'amount_paise')), 'count' => count($rows)];
    }
    $expired = $gateway->expiredSince($since);
    $page('home', [
        'days'    => $days,
        'month'   => array_sum(array_column($paid, 'amount_paise')),
        'count'   => count($paid),
        'rate'    => count($paid) + $expired ? (int) round(count($paid) / (count($paid) + $expired) * 100) : null,
        'live'    => $gateway->live(),
        'recent'  => $gateway->all('SELECT * FROM payments ORDER BY id DESC LIMIT 6'),
        'lastRun' => (int) $gateway->setting('worker_last_run'),
        'lastErr' => (string) $gateway->setting('worker_last_error'),
    ]);
}

if ($sub === '/payments' || $sub === '/payments.csv') {
    $q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
    $status = in_array($_GET['status'] ?? '', ['pending', 'paid', 'expired', 'cancelled'], true) ? $_GET['status'] : '';
    $where = [];
    $args = [];
    if ($status) {
        $where[] = 'status = ?';
        $args[] = $status;
    }
    if ($q !== '') {
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
        $where[] = "(reference LIKE ? ESCAPE '!' OR customer LIKE ? ESCAPE '!' OR utr LIKE ? ESCAPE '!')";
        array_push($args, $like, $like, $like);
    }
    $sql = ' FROM payments' . ($where ? ' WHERE ' . implode(' AND ', $where) : '');

    if ($sub === '/payments.csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="payments.csv"');
        $out = fopen('php://output', 'w');
        $cell = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : $v; // no spreadsheet formulas
        fputcsv($out, ['reference', 'customer', 'amount', 'paid_amount', 'status', 'utr', 'created'], ',', '"', '');
        foreach ($gateway->all('SELECT *' . $sql . ' ORDER BY id DESC', $args) as $p) {
            fputcsv($out, array_map($cell, [$p['reference'], $p['customer'], number_format($p['base_paise'] / 100, 2, '.', ''), number_format($p['amount_paise'] / 100, 2, '.', ''), $p['status'], $p['utr'], date('c', $p['created_at'])]), ',', '"', '');
        }
        exit;
    }

    $total = (int) $gateway->one('SELECT COUNT(*) AS n' . $sql, $args)['n'];
    $pages = max(1, (int) ceil($total / 25));
    $n = min($pages, max(1, (int) ($_GET['p'] ?? 1)));
    $page('payments', [
        'rows' => $gateway->all('SELECT *' . $sql . ' ORDER BY id DESC LIMIT 25 OFFSET ' . (($n - 1) * 25), $args),
        'q' => $q, 'status' => $status, 'n' => $n, 'pages' => $pages, 'total' => $total,
    ]);
}

if (preg_match('~^/payments/([a-f0-9]{32})$~', $sub, $m) && ($p = $gateway->find($m[1]))) {
    $page('payment', ['p' => $p, 'hooks' => $gateway->all('SELECT * FROM webhook_log WHERE payment_id = ? ORDER BY id DESC LIMIT 20', [$p['id']])]);
}

if ($sub === '/verification') {
    $test = $_SESSION['test'] ?? null;
    unset($_SESSION['test']);
    $page('verification', [
        'log' => $gateway->all('SELECT * FROM alert_log ORDER BY id DESC LIMIT 50'),
        'lastRun' => (int) $gateway->setting('worker_last_run'),
        'lastErr' => (string) $gateway->setting('worker_last_error'),
        'test' => $test,
    ]);
}

if ($sub === '/services') {
    $page('services', ['services' => $gateway->all('SELECT * FROM services ORDER BY id DESC')]);
}

if ($sub === '/developers') {
    $newKey = $_SESSION['new_key'] ?? null;
    unset($_SESSION['new_key']); // shown once
    $page('developers', [
        'keys' => $gateway->all('SELECT * FROM api_keys ORDER BY id DESC'),
        'newKey' => $newKey,
        'hooks' => $gateway->all('SELECT w.*, p.reference, p.token FROM webhook_log w JOIN payments p ON p.id = w.payment_id ORDER BY w.id DESC LIMIT 25'),
    ]);
}

if ($sub === '/settings') {
    $page('settings', ['notices' => $gateway->all('SELECT * FROM notifications ORDER BY id DESC LIMIT 15')]);
}

if ($sub === '/users') {
    $page('users', ['users' => $gateway->all('SELECT * FROM users ORDER BY id')]);
}

if ($sub === '/account') {
    $page('account');
}

if ($sub === '/activity') {
    $page('activity', ['log' => $gateway->all('SELECT * FROM audit_log ORDER BY id DESC LIMIT 100')]);
}

reply(404, ['error' => 'Not found']);
