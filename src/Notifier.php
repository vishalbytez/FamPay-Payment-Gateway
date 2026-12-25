<?php

namespace UpiGateway;

use RuntimeException;

/** Tells the owner about events, by email and webhook. Messages are queued and sent by the worker. */
class Notifier
{
    public const EVENTS = [
        'payment.paid'  => 'A payment is received',
        'alert.refused' => 'A payment alert email is refused (at most every 15 minutes)',
        'worker.error'  => 'Automatic approval stops working',
        'security'      => 'Settings or users change, or sign-in is locked',
    ];

    public static function queue(Gateway $gateway, string $event, string $title, string $message): void
    {
        $o = $gateway->config;
        if (!in_array($event, explode(',', $o['notify_events'] ?? ''), true)) {
            return;
        }
        foreach (['email' => $o['notify_email'] ?? '', 'webhook' => $o['owner_webhook_url'] ?? ''] as $channel => $target) {
            if ($target !== '') {
                $gateway->run(
                    'INSERT INTO notifications (created_at, channel, event, title, message, due, tries) VALUES (?, ?, ?, ?, ?, ?, 0)',
                    [time(), $channel, $event, substr($title, 0, 190), substr($message, 0, 1000), time()]
                );
            }
        }
    }

    /** Send what is due. Failures are retried up to 5 times. */
    public static function flush(Gateway $gateway): void
    {
        foreach ($gateway->all('SELECT * FROM notifications WHERE due IS NOT NULL AND due <= ? ORDER BY id LIMIT 10', [time()]) as $n) {
            // Claim it first, so the panel and the worker never send it twice.
            $claimed = $gateway->run('UPDATE notifications SET due = ?, tries = tries + 1 WHERE id = ? AND due = ?', [time() + 600, $n['id'], $n['due']])->rowCount();
            if (!$claimed) {
                continue;
            }
            try {
                self::deliver($gateway, $n['channel'], $n['event'], $n['title'], $n['message']);
                $gateway->run("UPDATE notifications SET due = NULL, sent_at = ?, error = '' WHERE id = ?", [time(), $n['id']]);
            } catch (RuntimeException $e) {
                $due = $n['tries'] >= 4 ? null : time() + 60 * 2 ** $n['tries'];
                $gateway->run('UPDATE notifications SET due = ?, error = ? WHERE id = ?', [$due, substr($e->getMessage(), 0, 250), $n['id']]);
            }
        }
    }

    public static function deliver(Gateway $gateway, string $channel, string $event, string $title, string $message): void
    {
        $o = $gateway->config;
        if ($channel === 'email') {
            Mailer::send($o, $o['notify_email'], "[{$o['business_name']}] {$title}", $message . "\n\n" . $o['base_url'] . '/admin');

            return;
        }

        $url = $o['owner_webhook_url'];
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $text = "{$title}\n{$message}";
        $payload = match (true) {
            // No mentions: names and references are typed by customers.
            in_array($host, ['discord.com', 'discordapp.com'], true) => ['content' => substr($text, 0, 1900), 'allowed_mentions' => ['parse' => []]],
            $host === 'hooks.slack.com' => ['text' => str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $text)],
            default => ['event' => $event, 'title' => $title, 'message' => $message, 'sent_at' => time()],
        };
        $code = $gateway->post($url, $payload);
        if ($code < 200 || $code >= 300) {
            throw new RuntimeException($code ? "Webhook answered HTTP {$code}" : 'No answer from the webhook address');
        }
    }
}
