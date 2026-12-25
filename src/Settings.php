<?php

namespace UpiGateway;

/**
 * Settings saved in the admin panel override config.php. Secrets that protect
 * the panel itself (passwords, API key, database) can only be set in the file.
 */
class Settings
{
    /** name => [group, label, help, needs the password again] */
    public const FIELDS = [
        'business_name'      => ['Branding', 'Business name', 'Shown on the checkout and admin panel.', false],
        'logo_url'           => ['Branding', 'Logo URL', 'An https address of a square image.', false],
        'accent_color'       => ['Branding', 'Accent colour', 'Six digit hex, for example #2563ff.', false],
        'timezone'           => ['Branding', 'Time zone', 'For example Asia/Kolkata.', false],
        'session_minutes'    => ['Payments', 'Checkout time limit', 'Minutes, from 1 to 30.', false],
        'upi_id'             => ['Payments', 'UPI ID', 'Customers pay to this address.', true],
        'notify_gmail'       => ['Mailbox', 'Alert mailbox', 'The address that receives payment alerts.', true],
        'gmail_app_password' => ['Mailbox', 'App password', 'Stored encrypted. Leave blank to keep the current one.', true],
        'imap_host'          => ['Mailbox', 'IMAP host', '', true],
        'imap_port'          => ['Mailbox', 'IMAP port', '', true],
        'alert_sender'       => ['Verification', 'Alert sender', 'The exact From address of your provider.', true],
        'alert_recipient'    => ['Verification', 'Alert recipient', 'Blank means the mailbox address.', true],
        'dkim_domain'        => ['Verification', 'DKIM domain', 'Blank means the sender domain.', true],
        'auth_server'        => ['Verification', 'Authentication server', 'Name at the start of Authentication-Results.', true],
        'amount_pattern'     => ['Verification', 'Amount pattern', 'Regular expression. Group 1 is the amount.', true],
        'notify_email'       => ['Notifications', 'Owner email', 'Gets an email for the events ticked below. Blank turns email off.', true],
        'owner_webhook_url'  => ['Notifications', 'Owner webhook URL', 'Discord, Slack or your own https address. Blank turns it off.', true],
        'smtp_host'          => ['Notifications', 'SMTP host', 'Blank uses Gmail with the alert mailbox.', true],
        'smtp_port'          => ['Notifications', 'SMTP port', '465 or 587.', true],
        'smtp_user'          => ['Notifications', 'SMTP user', '', true],
        'smtp_password'      => ['Notifications', 'SMTP password', 'Stored encrypted. Leave blank to keep the current one.', true],
        'smtp_from'          => ['Notifications', 'From address', 'Blank uses the SMTP user.', true],
    ];

    public const SECRETS = ['gmail_app_password', 'smtp_password'];

    /** These can be emptied from the panel. */
    public const CLEARABLE = ['notify_email', 'owner_webhook_url', 'smtp_host', 'smtp_user', 'smtp_from'];

    /** config.php values with the saved ones on top, and blanks filled in. */
    public static function resolve(array $file, Gateway $gateway): array
    {
        $c = $file;
        foreach ($gateway->all('SELECT name, value FROM settings') as $row) {
            $name = $row['name'];
            if ($name === 'notify_events') {
                $c[$name] = $row['value'];
            } elseif (isset(self::FIELDS[$name]) && ($row['value'] !== '' || in_array($name, self::CLEARABLE, true))) {
                $c[$name] = in_array($name, self::SECRETS, true) ? self::decrypt($row['value'], $file) : $row['value'];
            }
        }

        $c['business_name'] = $c['business_name'] ?: 'UPI Gateway';
        $c['accent_color'] = preg_match('/^#[0-9a-f]{6}$/i', $c['accent_color']) ? $c['accent_color'] : '#2563ff';
        $c['timezone'] = in_array($c['timezone'], timezone_identifiers_list(), true) ? $c['timezone'] : 'Asia/Kolkata';
        $c['session_minutes'] = min(30, max(1, (int) $c['session_minutes']));
        $c['alert_recipient'] = $c['alert_recipient'] ?: $c['notify_gmail'];
        $c['dkim_domain'] = $c['dkim_domain'] ?: substr(strrchr($c['alert_sender'], '@') ?: '@', 1);
        date_default_timezone_set($c['timezone']);

        return $c;
    }

    /** Returns an error message, or null when the value is acceptable. */
    public static function check(string $name, string $value): ?string
    {
        $ok = match ($name) {
            'upi_id' => (bool) preg_match('/^[\w.-]{2,}@[a-z]{2,}$/i', $value),
            'logo_url' => (bool) preg_match('~^https://\S+$~', $value),
            'owner_webhook_url' => (bool) preg_match('~^https://\S+$|^http://(127\.0\.0\.1|localhost)[:/]~', $value),
            'accent_color' => (bool) preg_match('/^#[0-9a-f]{6}$/i', $value),
            'timezone' => in_array($value, timezone_identifiers_list(), true),
            'session_minutes' => ctype_digit($value) && $value >= 1 && $value <= 30,
            'imap_port', 'smtp_port' => ctype_digit($value) && $value > 0 && $value < 65536,
            'imap_host', 'smtp_host', 'auth_server', 'dkim_domain' => (bool) preg_match('/^[a-z0-9.-]+$/i', $value),
            'notify_gmail', 'alert_sender', 'alert_recipient', 'notify_email', 'smtp_from' => (bool) filter_var($value, FILTER_VALIDATE_EMAIL),
            'amount_pattern' => @preg_match('~' . str_replace('~', '\~', $value) . '~u', '') !== false,
            default => strlen($value) <= 200,
        };

        return $ok ? null : self::FIELDS[$name][1] . ' is not valid.';
    }

    private static function key(array $file): string
    {
        return hash('sha256', 'settings|' . $file['webhook_secret'], true);
    }

    public static function encrypt(string $plain, array $file): string
    {
        $iv = random_bytes(12);
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key($file), OPENSSL_RAW_DATA, $iv, $tag);

        return base64_encode($iv . $tag . $cipher);
    }

    /** Empty when the value cannot be read, for example after webhook_secret changed. */
    public static function decrypt(string $stored, array $file): string
    {
        $raw = (string) base64_decode($stored, true);
        if (strlen($raw) < 29) {
            return '';
        }

        return (string) openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key($file), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    }
}
