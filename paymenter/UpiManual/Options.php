<?php

namespace Paymenter\Extensions\Gateways\UpiManual;

use App\Models\Gateway;
use Illuminate\Support\Facades\Storage;

/**
 * Every configurable value and its default, in one place.
 * A setting left blank in the admin panel falls back to the default here.
 */
class Options
{
    /** key => [label, type, default, description, required] */
    public static function fields(): array
    {
        return [
            'upi_id'             => ['UPI ID', 'text', '', 'Where customers pay, e.g. name@bank', true],
            'business_name'      => ['Business name', 'text', '', 'Shown at checkout and in UPI apps. Blank uses your company name.', false],
            'logo_url'           => ['Logo URL', 'text', '', 'Blank uses the Paymenter logo.', false],
            'accent_color'       => ['Accent colour', 'text', '#2563ff', 'Six digit hex colour.', false],
            'session_minutes'    => ['Session length (minutes)', 'text', '7', 'How long a QR code stays valid (1 to 30).', false],
            'max_slots_per_ip'   => ['Open sessions per IP', 'text', '2', 'Limits one visitor holding many paise slots.', false],
            'notify_gmail'       => ['Mailbox address', 'text', '', 'Mailbox that receives payment alerts.', true],
            'gmail_app_password' => ['Mailbox app password', 'password', '', 'App password used for IMAP and SMTP.', true],
            'alert_recipient'    => ['Address alerts are sent to', 'text', '', 'The To address on your provider\'s alerts. Set only if they go to another address and are auto-forwarded. Blank uses the mailbox address.', false],
            'alert_sender'       => ['Alert sender address', 'text', 'no-reply@famapp.in', 'Only emails from this address can approve a payment.', false],
            'dkim_domain'        => ['Signing domain (DKIM)', 'text', '', 'Domain that must have signed the alert. Blank uses the sender\'s domain.', false],
            'auth_server'        => ['Authentication server', 'text', 'mx.google.com', 'Name your mail provider writes in Authentication-Results.', false],
            'amount_pattern'     => ['Amount pattern', 'text', 'received\s+(?:₹|&#x20B9;|&#8377;|Rs\.?|INR)\s*([0-9,]+(?:\.[0-9]+)?)', 'Regular expression; the first group is the amount received.', false],
            'imap_host'          => ['IMAP host', 'text', 'imap.gmail.com', '', false],
            'imap_port'          => ['IMAP port (SSL)', 'text', '993', '', false],
            'smtp_host'          => ['SMTP host', 'text', 'smtp.gmail.com', '', false],
            'smtp_port'          => ['SMTP port', 'text', '587', '', false],
            'qr_url'             => ['QR image service', 'text', 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data={data}', '{data} is replaced by the payment link, which this service receives.', false],
            'qr_backup_url'      => ['Backup QR service', 'text', 'https://quickchart.io/qr?size=300&text={data}', 'Used if the first fails.', false],
        ];
    }

    /** Resolve all options through $read(key), applying defaults. */
    public static function resolve(callable $read): array
    {
        $o = [];
        foreach (self::fields() as $key => [, , $default]) {
            $value = trim((string) $read($key));
            $o[$key] = $value !== '' ? $value : $default;
        }

        $o['business_name'] = $o['business_name'] ?: (string) (config('settings.company_name') ?: config('app.name'));
        $o['logo_url'] = $o['logo_url'] ?: (config('settings.logo') ? Storage::url(config('settings.logo')) : '');
        $o['accent_color'] = preg_match('/^#[0-9a-f]{6}$/i', $o['accent_color']) ? $o['accent_color'] : '#2563ff';
        $o['session_minutes'] = min(30, max(1, (int) $o['session_minutes'] ?: 7));
        $o['max_slots_per_ip'] = max(1, (int) $o['max_slots_per_ip'] ?: 2);
        $o['alert_recipient'] = $o['alert_recipient'] ?: $o['notify_gmail'];
        $o['dkim_domain'] = $o['dkim_domain'] ?: substr(strrchr($o['alert_sender'], '@') ?: '@', 1);

        return $o;
    }

    /** For console and dashboard code, which has no gateway instance. */
    public static function fromDatabase(): array
    {
        $saved = Gateway::where('extension', 'UpiManual')->first()?->settings->pluck('value', 'key') ?? collect();

        return self::resolve(fn (string $key) => $saved->get($key));
    }
}
