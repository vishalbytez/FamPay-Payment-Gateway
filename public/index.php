<?php

// The only file the web server needs to reach.
require __DIR__ . '/../src/load.php';

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function js($value): string
{
    return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
}

function view(string $name, array $data): never
{
    extract($data);
    header('Content-Type: text/html; charset=utf-8');
    require __DIR__ . "/../views/{$name}.php";
    exit;
}

function reply(int $status, array $body): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($body);
    exit;
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');

try {
    $config = require __DIR__ . '/../src/config.php';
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
    $key = preg_replace('/^Bearer\s+/i', '', $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (!hash_equals($config['api_key'], $key)) {
        reply(401, ['error' => 'Wrong or missing API key']);
    }

    if ($method === 'POST' && $path === '/api/payments') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            reply(400, ['error' => 'Send a JSON body']);
        }
        try {
            $payment = $gateway->create($input);
        } catch (InvalidArgumentException $error) {
            reply(422, ['error' => $error->getMessage()]);
        } catch (RuntimeException $error) {
            reply(503, ['error' => $error->getMessage()]);
        }
        reply(201, UpiGateway\Gateway::present($payment) + ['checkout_url' => $config['base_url'] . '/pay/' . $payment['token']]);
    }

    if ($method === 'GET' && preg_match('~^/api/payments/([a-f0-9]{32})$~', $path, $m) && ($payment = $gateway->find($m[1]))) {
        reply(200, UpiGateway\Gateway::present($payment));
    }
    reply(404, ['error' => 'Not found']);
}

// The token in these two addresses is the secret: 128 random bits.
if (preg_match('~^/(pay|status)/([a-f0-9]{32})$~', $path, $m) && ($p = $gateway->find($m[2]))) {
    if ($m[1] === 'status') {
        reply(200, ['paid' => $p['status'] === 'paid', 'status' => $p['status']]);
    }

    $amount = number_format($p['amount_paise'] / 100, 2, '.', '');
    $link = sprintf(
        'upi://pay?pa=%s&pn=%s&am=%s&cu=INR&tn=%s',
        $config['upi_id'],
        rawurlencode($config['business_name']),
        $amount,
        rawurlencode($p['reference'])
    );
    $qr = fn (string $template) => str_replace('{data}', rawurlencode($link), $template);

    view('checkout', [
        'accent'     => $config['accent_color'],
        'bizName'    => $config['business_name'],
        'logoUrl'    => $config['logo_url'],
        'reference'  => $p['reference'],
        'amount'     => $amount,
        'upiId'      => $config['upi_id'],
        'upiString'  => $link,
        'qrUrl'      => $qr($config['qr_url']),
        'qrBackup'   => $qr($config['qr_backup_url']),
        'expiresTs'  => (int) $p['expires_at'],
        'minutes'    => $config['session_minutes'],
        'state'      => $p['status'] === 'paid' ? 'paid' : ($p['status'] === 'pending' && $p['expires_at'] > time() ? 'pay' : 'expired'),
        'statusUrl'  => $config['base_url'] . '/status/' . $p['token'],
        'returnUrl'  => $p['return_url'] ?: '',
    ]);
}

if ($path === '/dashboard') {
    // Ten wrong passwords from one address locks it out for 15 minutes.
    $fails = __DIR__ . '/../data/login-' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
    $count = is_file($fails) && filemtime($fails) > time() - 900 ? (int) file_get_contents($fails) : 0;
    if ($count >= 10) {
        reply(429, ['error' => 'Too many attempts. Wait 15 minutes.']);
    }
    $given = $_SERVER['PHP_AUTH_PW'] ?? null;
    if ($given === null || !hash_equals($config['dashboard_password'], $given)) {
        if ($given !== null) {
            file_put_contents($fails, (string) ($count + 1), LOCK_EX);
        }
        header('WWW-Authenticate: Basic realm="Gateway dashboard"');
        reply(401, ['error' => 'Sign in required']);
    }
    @unlink($fails);

    view('dashboard', require __DIR__ . '/../src/dashboard.php');
}

reply(404, ['error' => 'Not found']);
