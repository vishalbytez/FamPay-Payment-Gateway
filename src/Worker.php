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

            if (is_string($result)) {
                $log("Email {$uid} not applied: {$result}."); // stays unread
                continue;
            }

            $mailbox->markRead($uid);
            $log("Paid: {$result['reference']}");
        }
    }
}
