# FamPay UPI Payment Gateway

An open-source, self-hosted UPI gateway with no per-transaction fee. Use it from any website, app or bot through a small REST API. Payments are approved automatically from your UPI provider's alert emails.

Plain PHP, no Composer, no framework. Using Paymenter? See [paymenter/](paymenter/README.md).

## Screenshots

| Checkout | Dashboard |
| :---: | :---: |
| <img src="docs/screenshots/checkout.png" width="260" alt="Checkout page"> | <img src="docs/screenshots/dashboard.png" width="560" alt="Dashboard, light theme"> |

<img src="docs/screenshots/dashboard-dark.png" width="830" alt="Dashboard, dark theme">

Screenshots use demo data and a placeholder QR code.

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

## Docker

```sh
cp config.example.php config.php   # set base_url to http://localhost:8080 for a local try
sudo chgrp 33 config.php && chmod 640 config.php   # 33 is www-data inside the container
docker compose up -d --build
```

This starts the web server on `127.0.0.1:8080` and the worker. In production, put an HTTPS reverse proxy in front.

## Install without Docker

```sh
git clone https://github.com/vishalbytez/FamPay-Payment-Gateway.git
cd FamPay-Payment-Gateway
cp config.example.php config.php   # then fill in the first block
chmod 600 config.php
```

`config.php` and `data/` must be readable by the user that runs PHP, and `data/` writable. Run cron as that same user.

Point the web server at **`public/` only**. Nginx example:

```nginx
server {
    server_name pay.example.com;
    root /var/www/upi/public;
    location / { try_files $uri /index.php$is_args$args; }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
}
```

On Apache, set `public/` as the document root and enable `mod_rewrite`.

Add the worker to cron:

```cron
* * * * * php /var/www/upi/bin/worker.php >> /var/log/upi-gateway.log 2>&1
```

**Make one small real payment before going live.** Run `php bin/worker.php`; if an alert is refused, it prints why.

## API

Send `Authorization: Bearer <api_key>`. Call it from your server, never from a browser.

### Create a payment

```sh
curl -X POST https://pay.example.com/api/payments \
  -H "Authorization: Bearer $API_KEY" \
  -d '{"amount": 499, "reference": "ORDER-7", "customer": "Asha",
       "callback_url": "https://shop.example.com/upi-webhook",
       "return_url": "https://shop.example.com/orders/7"}'
```

`amount` and `reference` are required. The response:

```json
{"id":"a567…","reference":"ORDER-7","amount":"499.00","pay_amount":"499.01",
 "status":"pending","utr":null,"expires_at":1798191782,
 "checkout_url":"https://pay.example.com/pay/a567…"}
```

Creating the same open reference and amount again returns the same payment.

### Check a payment

`GET /api/payments/{id}` returns the same fields without `checkout_url`. `status` is `pending`, `paid` or `expired`.

### Webhook

A paid payment is POSTed to `callback_url` as `{"event":"payment.paid","payment":{…}}`. Failed deliveries are retried up to 10 times. **Verify the signature** before you deliver anything:

```php
$body = file_get_contents('php://input');
$time = $_SERVER['HTTP_X_GATEWAY_TIMESTAMP'] ?? '';
$sig  = $_SERVER['HTTP_X_GATEWAY_SIGNATURE'] ?? '';
if (abs(time() - (int) $time) > 300 || !hash_equals(hash_hmac('sha256', "$time.$body", $webhookSecret), $sig)) {
    http_response_code(401);
    exit;
}
```

Then check `reference` and `amount` against your order, and handle repeats safely.

## Dashboard

Open `/dashboard` and sign in with any user name and your `dashboard_password`. It shows volume, success rate, transactions, live slots and CSV export.

## Security

- An alert is accepted only if From and To match, your mail server reports a DKIM pass for the provider, the time fits the session and the UTR is new.
- Anyone with a checkout link can view that payment, so treat the link as private.
- Keep `config.php` out of git.
- This depends on the provider's email format. It is not a bank or a licensed payment aggregator; check the rules that apply to your business.

## Tests

```sh
php tests/run.php
```

## Layout

```
public/      web root (API, checkout, dashboard)
src/         gateway, email checks, mailbox
views/       checkout and dashboard pages
bin/         cron worker
data/        SQLite database
docs/        screenshots
paymenter/   Paymenter extension (uses the email checks in src/)
tests/
```

## License

[MIT](LICENSE)
