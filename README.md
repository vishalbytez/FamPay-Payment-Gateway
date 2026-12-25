# FamPay UPI Payment Gateway

An open-source, self-hosted UPI gateway with no per-transaction fee. Use it from any website, app or bot through a small REST API. Payments are approved automatically from your UPI provider's alert emails.

Plain PHP, no Composer, no framework. Using Paymenter? See [paymenter/](paymenter/README.md).

## Features

- **Hosted checkout** with QR code, UPI app link, countdown and automatic redirect
- **Automatic approval** from alert emails, with DKIM, sender, recipient, time and UTR checks
- **Admin panel:** payments, search, CSV export, payment links, manual approval, cancel
- **Verification tools:** alert log, email tester, mailbox connection test, worker status
- **Services:** a shareable payment page for each product
- **Developers:** REST API, multiple API keys, signed webhooks with delivery log and resend
- **Owner notifications** by email, Discord, Slack or your own webhook
- **Users and roles:** owner, staff and developer
- **Settings and activity log** in the browser

## Screenshots

All with demo data. Click an image to see it full size.

<table>
<tr>
<td align="center" valign="top" width="50%"><b>Checkout</b><br><a href="docs/screenshots/checkout.png"><img src="docs/screenshots/checkout.png" width="260" alt="Checkout"></a></td>
<td align="center" valign="top" width="50%"><b>Service payment page</b><br><a href="docs/screenshots/service-page.png"><img src="docs/screenshots/service-page.png" width="260" alt="Service payment page"></a></td>
</tr>
<tr>
<td align="center" valign="top" width="50%"><b>Dashboard</b><br><a href="docs/screenshots/dashboard.png"><img src="docs/screenshots/dashboard.png" width="420" alt="Dashboard"></a></td>
<td align="center" valign="top" width="50%"><b>Dark theme</b><br><a href="docs/screenshots/dashboard-dark.png"><img src="docs/screenshots/dashboard-dark.png" width="420" alt="Dark theme"></a></td>
</tr>
<tr>
<td align="center" valign="top" width="50%"><b>Payments</b><br><a href="docs/screenshots/payments.png"><img src="docs/screenshots/payments.png" width="420" alt="Payments"></a></td>
<td align="center" valign="top" width="50%"><b>Payment details</b><br><a href="docs/screenshots/payment-detail.png"><img src="docs/screenshots/payment-detail.png" width="420" alt="Payment details"></a></td>
</tr>
<tr>
<td align="center" valign="top" width="50%"><b>Verification</b><br><a href="docs/screenshots/verification.png"><img src="docs/screenshots/verification.png" width="420" alt="Verification"></a></td>
<td align="center" valign="top" width="50%"><b>Services</b><br><a href="docs/screenshots/services.png"><img src="docs/screenshots/services.png" width="420" alt="Services"></a></td>
</tr>
<tr>
<td align="center" valign="top" width="50%"><b>Developers</b><br><a href="docs/screenshots/developers.png"><img src="docs/screenshots/developers.png" width="420" alt="Developers"></a></td>
<td align="center" valign="top" width="50%"><b>Settings</b><br><a href="docs/screenshots/settings.png"><img src="docs/screenshots/settings.png" width="420" alt="Settings"></a></td>
</tr>
<tr>
<td align="center" valign="top" width="50%"><b>Owner notifications</b><br><a href="docs/screenshots/notifications.png"><img src="docs/screenshots/notifications.png" width="420" alt="Owner notifications"></a></td>
<td align="center" valign="top" width="50%"><b>Users and roles</b><br><a href="docs/screenshots/users.png"><img src="docs/screenshots/users.png" width="420" alt="Users and roles"></a></td>
</tr>
<tr>
<td align="center" valign="top" width="50%"><b>Staff view</b><br><a href="docs/screenshots/staff-view.png"><img src="docs/screenshots/staff-view.png" width="420" alt="Staff view"></a></td>
<td align="center" valign="top" width="50%"><b>Activity log</b><br><a href="docs/screenshots/activity.png"><img src="docs/screenshots/activity.png" width="420" alt="Activity log"></a></td>
</tr>
<tr>
<td align="center" valign="top" width="50%"><b>Sign in</b><br><a href="docs/screenshots/login.png"><img src="docs/screenshots/login.png" width="420" alt="Sign in"></a></td>
</tr>
</table>

## Documentation

| Guide | What is in it |
| :--- | :--- |
| [Installation](docs/installation.md) | Server, Docker, cron, first payment |
| [Configuration](docs/configuration.md) | Every setting |
| [Admin guide](docs/admin-guide.md) | Each panel page and user roles, with screenshots |
| [Notifications](docs/notifications.md) | Email and webhook alerts for the owner |
| [API reference](docs/api.md) | Endpoints, errors, examples |
| [Webhooks](docs/webhooks.md) | Events, signatures, retries |
| [Verification](docs/verification.md) | How a payment is confirmed |
| [Security](docs/security.md) | Protections and limits |
| [Troubleshooting](docs/troubleshooting.md) | Common problems |
| [Paymenter extension](paymenter/README.md) | For Paymenter users |

## How it works

1. Your server asks the gateway to create a payment.
2. You send the customer to the returned `checkout_url` (QR code, UPI app link, countdown).
3. The customer pays the exact amount. A few paise are added so each open payment is unique.
4. The worker reads the alert email, checks it and marks the payment paid.
5. The gateway calls your webhook, and the checkout sends the customer back to your site.

## Requirements

- PHP 8.1+ with `pdo_sqlite` (or `pdo_mysql`), `imap`, `iconv` and `openssl`. On PHP 8.4+, `imap` comes from PECL.
- HTTPS and cron.
- A UPI account that emails a DKIM-signed alert for each payment (defaults are for FamPay), and an IMAP mailbox with an app password (defaults are for Gmail).

## Quick start with Docker

```sh
cp config.example.php config.php   # fill in the first block
sudo chgrp 33 config.php && chmod 640 config.php
docker compose up -d --build
```

Then open `/admin`. See [installation](docs/installation.md) for the details and for a setup without Docker.

## Tests

```sh
php tests/run.php
```

## Layout

```
public/      web root (API, checkout, dashboard)
src/         gateway, email checks, mailbox
views/       checkout, service and admin pages
bin/         cron worker
data/        SQLite database
docs/        screenshots
paymenter/   Paymenter extension (uses the email checks in src/)
tests/
```

## License

[MIT](LICENSE)
