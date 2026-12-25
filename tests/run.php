<?php

// php tests/run.php  (needs pdo_sqlite, no mail server)
require __DIR__ . '/../src/load.php';

$o = [
    'db_dsn' => 'sqlite::memory:', 'db_user' => '', 'db_password' => '', 'session_minutes' => 7,
    'webhook_secret' => 'test', 'api_key' => 'main-key', 'alert_sender' => 'no-reply@famapp.in', 'alert_recipient' => 'me@example.test',
    'dkim_domain' => 'famapp.in', 'auth_server' => 'mx.google.com',
    'amount_pattern' => (require __DIR__ . '/../config.example.php')['amount_pattern'],
];

$failed = 0;
$check = function (string $name, bool $ok) use (&$failed) {
    echo ($ok ? 'ok   ' : 'FAIL ') . $name . PHP_EOL;
    $failed += !$ok;
};

$good = 'mx.google.com; dkim=pass header.i=@famapp.in header.s=a; spf=pass';
$mail = fn (array $c = []) => [
    'Authentication-Results: ' . ($c['auth'] ?? $good) . "\r\nFrom: " . ($c['from'] ?? 'FamPay <no-reply@famapp.in>')
        . "\r\nTo: " . ($c['to'] ?? 'me@example.test') . "\r\nDate: " . ($c['date'] ?? date(DATE_RFC2822)) . "\r\n",
    'You have successfully received ₹' . ($c['amount'] ?? '100.01') . ' from X. UTR: ' . ($c['utr'] ?? 'T1'),
];

$gateway = new UpiGateway\Gateway($o);
$first = $gateway->create(['amount' => 100, 'reference' => 'A']);
$check('first slot adds one paisa', (int) $first['amount_paise'] === 10001);
$check('same reference returns the same payment', $gateway->create(['amount' => 100, 'reference' => 'A'])['token'] === $first['token']);
$check('next order gets the next slot', (int) $gateway->create(['amount' => 100, 'reference' => 'B'])['amount_paise'] === 10002);
$check('amounts never collide across bases', (int) $gateway->create(['amount' => 100.01, 'reference' => 'C'])['amount_paise'] === 10003);
foreach (['bad amount' => ['amount' => -1, 'reference' => 'x'], 'bad URL' => ['amount' => 5, 'reference' => 'x', 'callback_url' => 'file:///etc/passwd']] as $name => $input) {
    try {
        $gateway->create($input);
        $check("rejects {$name}", false);
    } catch (InvalidArgumentException) {
        $check("rejects {$name}", true);
    }
}

$apply = function (array $change) use ($gateway, $mail, $o) {
    $box = new class($mail($change)) {
        public bool $read = false;
        public function __construct(private array $mail) {}
        public function unread(string $sender): array { return [1 => $this->mail]; }
        public function markRead(int $uid): void { $this->read = true; }
    };
    UpiGateway\Worker::readAlerts($gateway, $box, function () {});

    return $box->read;
};

$refused = [
    'no signature'        => ['auth' => 'mx.google.com; spf=pass'],
    'other domain'        => ['auth' => 'mx.google.com; dkim=pass header.i=@evil.test'],
    'look-alike domain'   => ['auth' => 'mx.google.com; dkim=pass header.i=@famapp.in.evil.test'],
    'injected in quotes'  => ['auth' => 'mx.google.com; spf=pass smtp.mailfrom="a;dkim=pass header.i=@famapp.in"@evil.test'],
    'other server'        => ['auth' => 'evil.test; dkim=pass header.i=@famapp.in'],
    'sender as name only' => ['from' => '"no-reply@famapp.in" <x@evil.test>'],
    'addressed elsewhere' => ['to' => 'attacker@example.test'],
    'old email'           => ['date' => date(DATE_RFC2822, time() - 7200)],
];
foreach ($refused as $name => $change) {
    $check("refuses {$name}", !$apply($change) && $gateway->find($first['token'])['status'] === 'pending');
}
$check('accepts a genuine alert', $apply([]) && $gateway->find($first['token'])['status'] === 'paid');
$check('refuses a reused UTR', !$apply(['amount' => '100.02']));

// Admin features
$x = $gateway->create(['amount' => 50, 'reference' => 'X']);
$check('cancel stops a pending payment', $gateway->cancel($x['token']) && $gateway->find($x['token'])['status'] === 'cancelled');
$check('cancel works only once', !$gateway->cancel($x['token']));
$check('manual approval needs a UTR', is_string($gateway->markPaid($x['token'], '')));
$check('manual approval refuses a used UTR', is_string($gateway->markPaid($x['token'], 'T1')));
$check('manual approval marks it paid', is_array($gateway->markPaid($x['token'], 'MANUAL123')));
$check('a paid payment cannot be approved again', is_string($gateway->markPaid($x['token'], 'MANUAL456')));
$key = $gateway->createApiKey('test');
$check('a new API key works', $gateway->validApiKey($key));
$gateway->revokeApiKey(1);
$check('a revoked key stops working', !$gateway->validApiKey($key));
$check('alerts are logged once', count($gateway->all("SELECT id FROM alert_log WHERE result = 'paid'")) === 1);
$file = ['webhook_secret' => 'abc'];
$check('stored secrets decrypt', UpiGateway\Settings::decrypt(UpiGateway\Settings::encrypt('pw 1', $file), $file) === 'pw 1');
$check('bad settings are refused', UpiGateway\Settings::check('upi_id', 'not an id') !== null && UpiGateway\Settings::check('imap_host', 'a/b') !== null);

// Roles and notifications
$check('owner can do everything', UpiGateway\Access::can('owner', 'settings') && UpiGateway\Access::can('owner', 'payments.approve'));
foreach (['staff', 'developer'] as $role) {
    foreach (['settings', 'users', 'activity', 'payments.approve'] as $permission) {
        $check("{$role} cannot use {$permission}", !UpiGateway\Access::can($role, $permission));
    }
}
$check('staff has no API keys, developer has', !UpiGateway\Access::can('staff', 'developers') && UpiGateway\Access::can('developer', 'developers'));
$check('unknown permission is refused', !UpiGateway\Access::can('owner', 'nope'));
$notify = new UpiGateway\Gateway($o + ['notify_events' => 'payment.paid,alert.refused', 'notify_email' => 'owner@example.test', 'owner_webhook_url' => '']);
$n = $notify->create(['amount' => 20, 'reference' => 'N']);
$notify->markPaid($n['token'], 'NOTIFY123');
$check('a payment queues an owner email', count($notify->all("SELECT id FROM notifications WHERE event = 'payment.paid'")) === 1);
$notify->logAlert('a', 'refused', 'test one');
$notify->logAlert('b', 'refused', 'test two');
$check('refused alerts are not spammed', count($notify->all("SELECT id FROM notifications WHERE event = 'alert.refused'")) === 1);

exit($failed ? 1 : 0);
