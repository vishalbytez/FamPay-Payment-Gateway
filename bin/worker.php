<?php

// Run every minute from cron: check alerts, release old slots, send webhooks.
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../src/load.php';
$config = require __DIR__ . '/../src/config.php';

$lock = fopen(__DIR__ . '/../data/worker.lock', 'c');
if (!flock($lock, LOCK_EX | LOCK_NB)) {
    exit; // the previous run is still going
}

$gateway = new UpiGateway\Gateway($config);
$status = 0;
try {
    UpiGateway\Worker::readAlerts($gateway, new UpiGateway\ImapMailbox($config), function ($line) {
        echo date('c ') . $line . PHP_EOL;
    });
} catch (RuntimeException $e) {
    fwrite(STDERR, date('c ') . $e->getMessage() . PHP_EOL);
    $status = 1;
}
$gateway->expire();
$gateway->sendWebhooks();
exit($status);
