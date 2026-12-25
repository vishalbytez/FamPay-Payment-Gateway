<?php

// Copy to config.php and fill in the first block. config.php is ignored by git.
return [
    'upi_id'             => '',  // where customers pay, e.g. name@bank
    'business_name'      => '',
    'base_url'           => '',  // public address of this gateway, e.g. https://pay.example.com
    'api_key'            => '',  // php -r "echo bin2hex(random_bytes(24));"
    'webhook_secret'     => '',  // a second random value
    'dashboard_password' => '',  // at least 12 characters
    'notify_gmail'       => '',  // mailbox that receives payment alerts
    'gmail_app_password' => '',

    // Optional. Blank means the default.
    'logo_url'        => '',
    'accent_color'    => '#2563ff',
    'timezone'        => 'Asia/Kolkata',
    'session_minutes' => 7,
    'alert_sender'    => 'no-reply@famapp.in',
    'alert_recipient' => '',     // blank: the mailbox address
    'dkim_domain'     => '',     // blank: the sender's domain
    'auth_server'     => 'mx.google.com',
    'amount_pattern'  => 'received\s+(?:₹|&#x20B9;|&#8377;|Rs\.?|INR)\s*([0-9,]+(?:\.[0-9]+)?)',
    'imap_host'       => 'imap.gmail.com',
    'imap_port'       => 993,
    'qr_url'          => 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data={data}',
    'qr_backup_url'   => 'https://quickchart.io/qr?size=300&text={data}',
    // Owner notifications. All can also be set in the admin panel.
    'notify_email'      => '',
    'owner_webhook_url' => '',   // Discord, Slack or your own address
    'notify_events'     => 'payment.paid,alert.refused,worker.error,security',
    'smtp_host'         => '',   // blank: Gmail, with the mailbox above
    'smtp_port'         => 465,
    'smtp_user'         => '',
    'smtp_password'     => '',
    'smtp_from'         => '',
    'db_dsn'          => '',     // blank: SQLite in data/. MySQL: mysql:host=127.0.0.1;dbname=upi
    'db_user'         => '',
    'db_password'     => '',
];
