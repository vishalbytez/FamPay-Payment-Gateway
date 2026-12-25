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
    }

    private function run(string $sql, array $args = []): \PDOStatement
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

        return $done ? $this->find($payment['token']) : 'the payment was already closed';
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
            $body = json_encode(['event' => 'payment.paid', 'payment' => self::present($p)]);
            $time = time();
            $signature = hash_hmac('sha256', "{$time}.{$body}", $this->config['webhook_secret']);
            $context = stream_context_create(['http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\nX-Gateway-Timestamp: {$time}\r\nX-Gateway-Signature: {$signature}\r\n",
                'content' => $body,
                'timeout' => 10,
                'follow_location' => 0,
                'ignore_errors' => true,
            ]]);
            $headers = @get_headers($p['callback_url'], false, $context) ?: [];
            $ok = (bool) preg_match('~^HTTP/\S+ 2\d\d~', $headers[0] ?? '');

            $tries = $p['webhook_tries'] + 1;
            $next = $ok || $tries >= 10 ? null : time() + min(3600, 60 * 2 ** ($tries - 1));
            $this->run('UPDATE payments SET webhook_due = ?, webhook_tries = ? WHERE id = ?', [$next, $tries, $p['id']]);
        }
    }

    public function recent(int $limit = 500): array
    {
        return $this->run('SELECT * FROM payments ORDER BY id DESC LIMIT ' . $limit)->fetchAll();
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
