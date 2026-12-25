<?php

// Run every minute from cron: check alerts, release old slots, send webhooks.
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../src/load.php';
$file = require __DIR__ . '/../src/config.php';

$lock = fopen(__DIR__ . '/../data/worker.lock', 'c');
if (!flock($lock, LOCK_EX | LOCK_NB)) {
    exit; // the previous run is still going
}

$config = UpiGateway\Settings::resolve($file, new UpiGateway\Gateway($file));
$gateway = new UpiGateway\Gateway($config);
$status = 0;
$error = '';
try {
    UpiGateway\Worker::readAlerts($gateway, new UpiGateway\ImapMailbox($config), function ($line) {
        echo date('c ') . $line . PHP_EOL;
    });
} catch (RuntimeException $e) {
    $error = $e->getMessage();
    fwrite(STDERR, date('c ') . $error . PHP_EOL);
    $status = 1;
}
$gateway->expire();
$gateway->sendWebhooks();
if ($error !== '' && $error !== (string) $gateway->setting('worker_last_error')) {
    UpiGateway\Notifier::queue($gateway, 'worker.error', 'Automatic approval is not working', $error);
}
UpiGateway\Notifier::flush($gateway);
$gateway->setSetting('worker_last_run', (string) time());
$gateway->setSetting('worker_last_error', $error);
exit($status);
