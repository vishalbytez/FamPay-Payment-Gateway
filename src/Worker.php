<?php

namespace UpiGateway;

class Worker
{
    /** $mailbox is an ImapMailbox, or anything with unread() and markRead(). */
    public static function readAlerts(Gateway $gateway, object $mailbox, callable $log): void
    {
        foreach ($mailbox->unread($gateway->config['alert_sender']) as $uid => [$headers, $body]) {
            $alert = AlertParser::parse($headers, $body, $gateway->config);
            $result = is_string($alert) ? $alert : $gateway->approve($alert);

            $seen = $uid . '|' . $headers;
            if (is_string($result)) {
                $parsed = is_array($alert) ? $alert : [];
                $gateway->logAlert($seen, 'refused', $result, $parsed['paise'] ?? null, $parsed['utr'] ?? null);
                $log("Email {$uid} not applied: {$result}."); // stays unread
                continue;
            }

            $gateway->logAlert($seen, 'paid', '', $alert['paise'], $alert['utr'], $result['reference']);
            $mailbox->markRead($uid);
            $log("Paid: {$result['reference']}");
        }
    }
}
