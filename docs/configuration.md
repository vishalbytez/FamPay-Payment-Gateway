# Configuration

`config.php` holds the base settings. Values saved in **Admin → Settings** override it.

## Only in config.php

| Key | Meaning |
| :--- | :--- |
| `base_url` | Public address of the gateway |
| `api_key` | Main API key, 24+ characters |
| `webhook_secret` | Signs webhooks and encrypts the stored mailbox password, 24+ characters |
| `dashboard_password` | Admin password, 12+ characters. Changing it signs everyone out |
| `db_dsn`, `db_user`, `db_password` | Blank `db_dsn` means SQLite in `data/` |
| `qr_url`, `qr_backup_url` | QR image services; `{data}` is replaced by the UPI link |

If you change `webhook_secret`, save the app password again in Settings and update your webhook receivers.

The default QR services are third parties that receive the UPI link (UPI ID, amount, reference). Point these at your own service if you do not want that.

Owner notification settings (`notify_email`, `owner_webhook_url`, `notify_events`, `smtp_*`) are described in [notifications](notifications.md).

## Also editable in the panel

| Key | Default | Meaning |
| :--- | :--- | :--- |
| `upi_id` | required | Where customers pay |
| `business_name` | UPI Gateway | Shown to customers |
| `logo_url` | none | https image |
| `accent_color` | `#2563ff` | Theme colour |
| `timezone` | `Asia/Kolkata` | For times shown |
| `session_minutes` | 7 | Checkout time limit, 1 to 30 |
| `notify_gmail`, `gmail_app_password` | none | Alert mailbox |
| `imap_host`, `imap_port` | `imap.gmail.com`, 993 | |
| `alert_sender` | `no-reply@famapp.in` | Exact From address |
| `alert_recipient` | the mailbox | Exact To address |
| `dkim_domain` | sender's domain | Must pass DKIM |
| `auth_server` | `mx.google.com` | Server that reports the DKIM result |
| `amount_pattern` | FamPay wording | Regular expression, group 1 is the amount |

Payment, mailbox and verification changes ask for your password again.
