<?php

namespace UpiGateway;

use PDO;
use PDOException;

/**
 * Payments for the standalone gateway, on SQLite or MySQL.
 *
 * Money is stored in paise. open_amount is unique and set only while a payment
 * waits, so two open payments can never ask for the same amount.
 */
class Gateway
{
    private PDO $db;

    /** Who is acting, for the activity log. */
    public string $actor = '';

    public function __construct(public readonly array $config)
    {
        $this->db = new PDO($config['db_dsn'], $config['db_user'] ?: null, $config['db_password'] ?: null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $mysql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
        if (!$mysql) {
            $this->db->exec('PRAGMA busy_timeout = 5000');
        }
        $id = $mysql ? 'BIGINT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $this->db->exec("CREATE TABLE IF NOT EXISTS payments (
            id {$id},
            token CHAR(32) NOT NULL UNIQUE,
            reference VARCHAR(100) NOT NULL,
            customer VARCHAR(190) NOT NULL DEFAULT '',
            base_paise BIGINT NOT NULL,
            amount_paise BIGINT NOT NULL,
            open_amount BIGINT NULL UNIQUE,
            status VARCHAR(10) NOT NULL,
            utr VARCHAR(50) NULL UNIQUE,
            ip VARCHAR(45) NOT NULL DEFAULT '',
            callback_url TEXT NULL,
            return_url TEXT NULL,
            webhook_due BIGINT NULL,
            webhook_tries INT NOT NULL DEFAULT 0,
            created_at BIGINT NOT NULL,
            updated_at BIGINT NOT NULL,
            expires_at BIGINT NOT NULL
        )");
        $this->db->exec('CREATE TABLE IF NOT EXISTS settings (name VARCHAR(64) NOT NULL PRIMARY KEY, value TEXT NOT NULL)');
        $this->db->exec("CREATE TABLE IF NOT EXISTS api_keys (id {$id}, name VARCHAR(100) NOT NULL, hash CHAR(64) NOT NULL UNIQUE, hint VARCHAR(12) NOT NULL, created_at BIGINT NOT NULL, used_at BIGINT NULL, revoked_at BIGINT NULL)");
        $this->db->exec("CREATE TABLE IF NOT EXISTS services (id {$id}, slug VARCHAR(60) NOT NULL UNIQUE, name VARCHAR(100) NOT NULL, description VARCHAR(500) NOT NULL DEFAULT '', price_paise BIGINT NOT NULL DEFAULT 0, active INT NOT NULL DEFAULT 1, created_at BIGINT NOT NULL)");
        $this->db->exec("CREATE TABLE IF NOT EXISTS alert_log (id {$id}, hash CHAR(40) NOT NULL UNIQUE, created_at BIGINT NOT NULL, result VARCHAR(10) NOT NULL, reason VARCHAR(255) NOT NULL DEFAULT '', paise BIGINT NULL, utr VARCHAR(50) NULL, reference VARCHAR(100) NULL)");
        $this->db->exec("CREATE TABLE IF NOT EXISTS webhook_log (id {$id}, payment_id BIGINT NOT NULL, created_at BIGINT NOT NULL, status_code INT NOT NULL, ok INT NOT NULL)");
        $this->db->exec("CREATE TABLE IF NOT EXISTS audit_log (id {$id}, created_at BIGINT NOT NULL, action VARCHAR(60) NOT NULL, detail VARCHAR(255) NOT NULL DEFAULT '', actor VARCHAR(100) NOT NULL DEFAULT '', ip VARCHAR(45) NOT NULL DEFAULT '')");
        $this->db->exec("CREATE TABLE IF NOT EXISTS users (id {$id}, name VARCHAR(100) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL, active INT NOT NULL DEFAULT 1, created_at BIGINT NOT NULL, login_at BIGINT NULL)");
        $this->db->exec("CREATE TABLE IF NOT EXISTS notifications (id {$id}, created_at BIGINT NOT NULL, channel VARCHAR(10) NOT NULL, event VARCHAR(30) NOT NULL, title VARCHAR(190) NOT NULL, message VARCHAR(1000) NOT NULL, due BIGINT NULL, tries INT NOT NULL DEFAULT 0, sent_at BIGINT NULL, error VARCHAR(255) NOT NULL DEFAULT '')");
    }

    public function all(string $sql, array $args = []): array
    {
        return $this->run($sql, $args)->fetchAll();
    }

    public function one(string $sql, array $args = []): ?array
    {
        return $this->run($sql, $args)->fetch() ?: null;
    }

    public function setting(string $name): ?string
    {
        return $this->one('SELECT value FROM settings WHERE name = ?', [$name])['value'] ?? null;
    }

    public function setSetting(string $name, string $value): void
    {
        $this->db->beginTransaction();
        $this->run('DELETE FROM settings WHERE name = ?', [$name]);
        $this->run('INSERT INTO settings (name, value) VALUES (?, ?)', [$name, $value]);
        $this->db->commit();
    }

    public function audit(string $action, string $detail = '', string $ip = ''): void
    {
        $this->run('INSERT INTO audit_log (created_at, action, detail, actor, ip) VALUES (?, ?, ?, ?, ?)', [time(), $action, substr($detail, 0, 255), substr($this->actor, 0, 100), substr($ip, 0, 45)]);
    }

    /** Record what happened to an alert email. The same email and outcome is stored once. */
    public function logAlert(string $fingerprint, string $result, string $reason = '', ?int $paise = null, ?string $utr = null, ?string $reference = null): void
    {
        try {
            $this->run(
                'INSERT INTO alert_log (hash, created_at, result, reason, paise, utr, reference) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [sha1($fingerprint . "|{$result}|{$reason}"), time(), $result, substr($reason, 0, 255), $paise, $utr, $reference]
            );
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }

            return; // already seen
        }
        $recent = $this->one("SELECT id FROM notifications WHERE event = 'alert.refused' AND created_at > ?", [time() - 900]);
        if ($result === 'refused' && !$recent) {
            Notifier::queue($this, 'alert.refused', 'A payment alert was refused', "Reason: {$reason}" . ($paise === null ? '' : "\nAmount: " . number_format($paise / 100, 2)));
        }
    }

    private function announcePaid(array $p, string $how): array
    {
        Notifier::queue($this, 'payment.paid', 'Payment received: ₹' . number_format($p['amount_paise'] / 100, 2), "Reference: {$p['reference']}\nCustomer: " . ($p['customer'] ?: '-') . "\nUTR: " . ($p['utr'] ?: '-') . "\nConfirmed by: {$how}");

        return $p;
    }

    public function createApiKey(string $name): string
    {
        $key = 'upi_' . bin2hex(random_bytes(24));
        $this->run('INSERT INTO api_keys (name, hash, hint, created_at) VALUES (?, ?, ?, ?)', [substr($name, 0, 100), hash('sha256', $key), substr($key, -6), time()]);

        return $key;
    }

    public function revokeApiKey(int $id): void
    {
        $this->run('UPDATE api_keys SET revoked_at = ? WHERE id = ? AND revoked_at IS NULL', [time(), $id]);
    }

    /** The key from config.php, or a key made in the admin panel that is not revoked. */
    public function validApiKey(string $key): bool
    {
        if ($key === '') {
            return false;
        }
        if (hash_equals($this->config['api_key'], $key)) {
            return true;
        }
        $row = $this->one('SELECT id FROM api_keys WHERE hash = ? AND revoked_at IS NULL', [hash('sha256', $key)]);
        if ($row) {
            $this->run('UPDATE api_keys SET used_at = ? WHERE id = ?', [time(), $row['id']]);
        }

        return (bool) $row;
    }

    /** Stop waiting for a payment. Its amount stays reserved until the grace period ends. */
    public function cancel(string $token): bool
    {
        return (bool) $this->run("UPDATE payments SET status = 'cancelled', expires_at = ?, updated_at = ? WHERE token = ? AND status = 'pending'", [time(), time(), $token])->rowCount();
    }

    /** An admin confirms a payment by hand, for example when its alert never arrived. */
    public function markPaid(string $token, string $utr): array|string
    {
        $utr = strtoupper(trim($utr));
        if (!preg_match('/^[A-Z0-9]{6,50}$/', $utr)) {
            return 'Enter the UTR: 6 to 50 letters and digits.';
        }
        try {
            $done = $this->run(
                "UPDATE payments SET status = 'paid', open_amount = NULL, utr = ?, webhook_due = CASE WHEN callback_url IS NULL OR callback_url = '' THEN NULL ELSE ? END, webhook_tries = 0, updated_at = ? WHERE token = ? AND status <> 'paid'",
                [$utr, time(), time(), $token]
            )->rowCount();
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }

            return 'That UTR is already used by another payment.';
        }

        return $done ? $this->announcePaid($this->find($token), $this->actor ?: 'admin') : 'That payment is already paid or does not exist.';
    }

    public function run(string $sql, array $args = []): \PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($args);

        return $statement;
    }

    public function find(string $token): ?array
    {
        return $this->run('SELECT * FROM payments WHERE token = ?', [$token])->fetch() ?: null;
    }

    /** Create a payment. Repeating the same open reference and amount returns the first one. */
    public function create(array $in): array
    {
        $amount = $in['amount'] ?? null;
        $reference = is_scalar($in['reference'] ?? null) ? trim((string) $in['reference']) : '';
        if (!is_numeric($amount) || $amount < 1 || $amount > 100000 || abs($amount * 100 - round($amount * 100)) > 0.001) {
            throw new \InvalidArgumentException('amount must be from 1 to 100000 with at most two decimals');
        }
        if ($reference === '' || strlen($reference) > 100) {
            throw new \InvalidArgumentException('reference is required, up to 100 characters');
        }
        foreach (['callback_url', 'return_url'] as $key) {
            if (!empty($in[$key]) && !(is_string($in[$key]) && preg_match('~^https?://~i', $in[$key]) && filter_var($in[$key], FILTER_VALIDATE_URL))) {
                throw new \InvalidArgumentException("{$key} must be an http or https URL");
            }
        }

        $base = (int) round($amount * 100);
        $now = time();
        $this->expire();

        $open = $this->run("SELECT * FROM payments WHERE reference = ? AND base_paise = ? AND status = 'pending' AND expires_at > ?", [$reference, $base, $now])->fetch();
        if ($open) {
            return $open;
        }

        for ($offset = 1; $offset <= 99; $offset++) {
            $token = bin2hex(random_bytes(16));
            try {
                $this->run(
                    "INSERT INTO payments (token, reference, customer, base_paise, amount_paise, open_amount, status, ip, callback_url, return_url, created_at, updated_at, expires_at)
                     VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?, ?, ?)",
                    [
                        $token, $reference, substr((string) ($in['customer'] ?? ''), 0, 190), $base, $base + $offset, $base + $offset,
                        substr((string) ($in['ip'] ?? ''), 0, 45), $in['callback_url'] ?? null, $in['return_url'] ?? null,
                        $now, $now, $now + $this->config['session_minutes'] * 60,
                    ]
                );

                return $this->find($token);
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e; // anything but "amount already taken"
                }
            }
        }

        throw new \RuntimeException('All payment slots for this amount are busy. Try again in a few minutes.');
    }

    /** Release slots, with a grace period for alerts that arrive late. */
    public function expire(): void
    {
        $this->run("UPDATE payments SET status = 'expired', open_amount = NULL, updated_at = ? WHERE status = 'pending' AND expires_at < ?", [time(), time() - 300]);
        $this->run("UPDATE payments SET open_amount = NULL WHERE status = 'cancelled' AND open_amount IS NOT NULL AND expires_at < ?", [time() - 300]);
    }

    /** Apply a parsed alert. Returns the paid payment, or the reason it was not applied. */
    public function approve(array $alert): array|string
    {
        $payment = $this->run("SELECT * FROM payments WHERE open_amount = ? AND status = 'pending'", [$alert['paise']])->fetch();
        if (!$payment) {
            return 'no open payment has this amount';
        }
        if ($alert['sent_at'] < $payment['created_at'] - 300 || $alert['sent_at'] > $payment['expires_at'] + 120) {
            return 'it was not sent during the payment session';
        }

        try {
            $done = $this->run(
                "UPDATE payments SET status = 'paid', open_amount = NULL, utr = ?, webhook_due = ?, updated_at = ? WHERE id = ? AND status = 'pending'",
                [$alert['utr'], $payment['callback_url'] ? time() : null, time(), $payment['id']]
            )->rowCount();
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }

            return 'this UTR was already used';
        }

        return $done ? $this->announcePaid($this->find($payment['token']), 'alert email') : 'the payment was already closed';
    }

    /** The public shape of a payment, used by the API and webhooks. */
    public static function present(array $p): array
    {
        return [
            'id'         => $p['token'],
            'reference'  => $p['reference'],
            'amount'     => number_format($p['base_paise'] / 100, 2, '.', ''),
            'pay_amount' => number_format($p['amount_paise'] / 100, 2, '.', ''),
            'status'     => $p['status'],
            'utr'        => $p['utr'],
            'expires_at' => (int) $p['expires_at'],
        ];
    }

    /** POST signed webhooks that are due. Failures are retried with growing gaps. */
    public function sendWebhooks(): void
    {
        $due = $this->run('SELECT * FROM payments WHERE webhook_due IS NOT NULL AND webhook_due <= ? LIMIT 20', [time()])->fetchAll();
        foreach ($due as $p) {
            $code = $this->post($p['callback_url'], ['event' => 'payment.paid', 'payment' => self::present($p)]);
            $ok = $code >= 200 && $code < 300;

            $tries = $p['webhook_tries'] + 1;
            $next = $ok || $tries >= 10 ? null : time() + min(3600, 60 * 2 ** ($tries - 1));
            $this->run('UPDATE payments SET webhook_due = ?, webhook_tries = ? WHERE id = ?', [$next, $tries, $p['id']]);
            $this->run('INSERT INTO webhook_log (payment_id, created_at, status_code, ok) VALUES (?, ?, ?, ?)', [$p['id'], time(), $code, (int) $ok]);
        }
    }

    /** Send one signed request. Returns the HTTP status, or 0 if nothing answered. Redirects are not followed. */
    public function post(string $url, array $payload): int
    {
        if (!preg_match('~^https?://~i', $url)) {
            return 0;
        }
        $body = json_encode($payload);
        $time = time();
        $signature = hash_hmac('sha256', "{$time}.{$body}", $this->config['webhook_secret']);
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\nUser-Agent: UpiGateway\r\nX-Gateway-Timestamp: {$time}\r\nX-Gateway-Signature: {$signature}\r\n",
            'content' => $body,
            'timeout' => 10,
            'follow_location' => 0,
            'ignore_errors' => true,
        ]]);
        $headers = @get_headers($url, false, $context) ?: [];

        return preg_match('~^HTTP/\S+ (\d{3})~', $headers[0] ?? '', $m) ? (int) $m[1] : 0;
    }

    public function paidSince(int $time): array
    {
        return $this->run("SELECT amount_paise, updated_at FROM payments WHERE status = 'paid' AND updated_at >= ?", [$time])->fetchAll();
    }

    public function expiredSince(int $time): int
    {
        return (int) $this->run("SELECT COUNT(*) FROM payments WHERE created_at >= ? AND (status = 'expired' OR (status = 'pending' AND expires_at <= ?))", [$time, time()])->fetchColumn();
    }

    public function live(): array
    {
        return $this->run("SELECT base_paise, amount_paise FROM payments WHERE status = 'pending' AND expires_at > ?", [time()])->fetchAll();
    }
}
