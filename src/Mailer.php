<?php

namespace UpiGateway;

use RuntimeException;

/** A small SMTP client. TLS is required, except for a mail server on this machine. */
class Mailer
{
    public static function send(array $o, string $to, string $subject, string $body): void
    {
        $host = $o['smtp_host'];
        $port = (int) $o['smtp_port'];
        $user = $o['smtp_user'];
        $password = $o['smtp_password'];
        // Nothing set: use the Gmail account that reads the alerts. Its password only ever goes to Gmail.
        if ($host === '' && $o['imap_host'] === 'imap.gmail.com') {
            [$host, $port, $user, $password] = ['smtp.gmail.com', 465, $o['notify_gmail'], $o['gmail_app_password']];
        }
        $from = $o['smtp_from'] ?: $user;
        foreach ([$to, $from] as $address) {
            if (!filter_var($address, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Email sender or recipient address is not valid.');
            }
        }
        if (!preg_match('/^[a-z0-9.-]+$/i', $host)) {
            throw new RuntimeException('SMTP host is not set.');
        }

        $local = in_array($host, ['127.0.0.1', 'localhost'], true);
        $socket = @stream_socket_client(($port === 465 ? 'ssl://' : 'tcp://') . "{$host}:{$port}", $code, $error, 10);
        if (!$socket) {
            throw new RuntimeException("Cannot reach the SMTP server: {$error}");
        }
        stream_set_timeout($socket, 10);

        $talk = function (?string $line, int $expect) use ($socket): void {
            if ($line !== null) {
                fwrite($socket, $line . "\r\n");
            }
            do {
                $reply = fgets($socket, 1000);
            } while ($reply !== false && ($reply[3] ?? '') === '-');
            if ($reply === false || (int) $reply !== $expect) {
                throw new RuntimeException('SMTP error: ' . trim((string) ($reply ?: 'no answer')));
            }
        };

        try {
            $talk(null, 220);
            $talk('EHLO gateway', 250);
            if ($port !== 465 && !$local) {
                $talk('STARTTLS', 220);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('SMTP server did not start TLS.');
                }
                $talk('EHLO gateway', 250);
            }
            if ($user !== '' && $password !== '') {
                $talk('AUTH LOGIN', 334);
                $talk(base64_encode($user), 334);
                $talk(base64_encode($password), 235);
            }
            $talk("MAIL FROM:<{$from}>", 250);
            $talk("RCPT TO:<{$to}>", 250);
            $talk('DATA', 354);
            // Encoded subject and body: no header injection, no lone dots.
            $talk(implode("\r\n", [
                "From: <{$from}>",
                "To: <{$to}>",
                'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
                'Date: ' . date(DATE_RFC2822),
                'Message-ID: <' . bin2hex(random_bytes(12)) . '@gateway>',
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                '',
                chunk_split(base64_encode($body)) . '.',
            ]), 250);
            fwrite($socket, "QUIT\r\n");
        } finally {
            fclose($socket);
        }
    }
}
