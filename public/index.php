<?php

// The only file the web server needs to reach.
require __DIR__ . '/../src/load.php';
require __DIR__ . '/../src/http.php';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');

try {
    $file = require __DIR__ . '/../src/config.php';
    $config = UpiGateway\Settings::resolve($file, new UpiGateway\Gateway($file));
    $gateway = new UpiGateway\Gateway($config);
} catch (Throwable $error) {
    error_log($error->getMessage());
    reply(500, ['error' => 'The gateway is not set up. See the server error log.']);
}

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
// Works at a domain root, in a sub-folder, and without rewrite rules.
$prefix = rtrim((string) parse_url($config['base_url'], PHP_URL_PATH), '/');
if ($prefix !== '' && str_starts_with($path, $prefix . '/')) {
    $path = substr($path, strlen($prefix));
}
$path = preg_replace('~^/index\.php~', '', $path) ?: '/';
$method = $_SERVER['REQUEST_METHOD'];

if (str_starts_with($path, '/api/')) {
    require __DIR__ . '/../src/api.php';
}
if ($path === '/dashboard' || $path === '/admin' || str_starts_with($path, '/admin/')) {
    require __DIR__ . '/../src/admin.php';
}
require __DIR__ . '/../src/checkout.php';
