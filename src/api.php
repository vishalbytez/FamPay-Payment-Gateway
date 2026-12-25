<?php

/** REST API. Expects $gateway, $config, $path and $method. */
$key = preg_replace('/^Bearer\s+/i', '', $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
if (!$gateway->validApiKey($key)) {
    reply(401, ['error' => 'Wrong or missing API key']);
}
$present = fn (array $p) => UpiGateway\Gateway::present($p) + ['checkout_url' => $config['base_url'] . '/pay/' . $p['token']];

if ($path === '/api/health' && $method === 'GET') {
    $last = (int) $gateway->setting('worker_last_run');
    reply(200, [
        'ok' => $last > time() - 180 && !$gateway->setting('worker_last_error'),
        'worker_last_run' => $last ?: null,
        'worker_last_error' => $gateway->setting('worker_last_error') ?: null,
    ]);
}

if ($path === '/api/payments' && $method === 'POST') {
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
    reply(201, $present($payment));
}

if ($path === '/api/payments' && $method === 'GET') {
    $where = [];
    $args = [];
    foreach (['status', 'reference'] as $filter) {
        if (is_string($_GET[$filter] ?? null) && $_GET[$filter] !== '') {
            $where[] = "{$filter} = ?";
            $args[] = $_GET[$filter];
        }
    }
    $limit = min(100, max(1, (int) ($_GET['limit'] ?? 20)));
    $offset = max(0, (int) ($_GET['offset'] ?? 0));
    $rows = $gateway->all('SELECT * FROM payments' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}", $args);
    reply(200, ['data' => array_map($present, $rows), 'limit' => $limit, 'offset' => $offset]);
}

if (preg_match('~^/api/payments/([a-f0-9]{32})(/cancel)?$~', $path, $m) && ($payment = $gateway->find($m[1]))) {
    if (empty($m[2]) && $method === 'GET') {
        reply(200, $present($payment));
    }
    if (!empty($m[2]) && $method === 'POST') {
        if (!$gateway->cancel($m[1])) {
            reply(409, ['error' => 'Only a pending payment can be cancelled']);
        }
        reply(200, $present($gateway->find($m[1])));
    }
}
reply(404, ['error' => 'Not found']);
