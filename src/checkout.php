<?php

/** Public pages: checkout, status polling and service payment links. */

// The token in these addresses is the secret: 128 random bits.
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

if (preg_match('~^/s/([a-z0-9-]{1,60})$~', $path, $m) && ($service = $gateway->one('SELECT * FROM services WHERE slug = ? AND active = 1', [$m[1]]))) {
    $error = '';
    if ($method === 'POST') {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $open = (int) $gateway->one("SELECT COUNT(*) AS n FROM payments WHERE ip = ? AND status = 'pending' AND expires_at > ?", [$ip, time()])['n'];
        $name = trim((string) ($_POST['customer'] ?? ''));
        if ($open >= 3) {
            $error = 'You already have 3 payments open. Finish one or wait a few minutes.';
        } elseif ($name === '') {
            $error = 'Enter your name.';
        } else {
            try {
                $payment = $gateway->create([
                    'amount'    => $service['price_paise'] ? $service['price_paise'] / 100 : ($_POST['amount'] ?? null),
                    'reference' => $service['slug'] . '-' . strtoupper(bin2hex(random_bytes(3))),
                    'customer'  => $name,
                    'ip'        => $ip,
                ]);
                header('Location: ' . $prefix . '/pay/' . $payment['token'], true, 303);
                exit;
            } catch (InvalidArgumentException) {
                $error = 'Enter an amount from 1 to 100000.';
            } catch (RuntimeException $busy) {
                $error = $busy->getMessage();
            }
        }
    }
    view('service', ['accent' => $config['accent_color'], 'bizName' => $config['business_name'], 'logoUrl' => $config['logo_url'], 'service' => $service, 'error' => $error]);
}

reply(404, ['error' => 'Not found']);
