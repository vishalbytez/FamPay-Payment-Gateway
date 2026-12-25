# Installation

## What you need

- PHP 8.1+ with `pdo_sqlite` or `pdo_mysql`, `imap`, `iconv` and `openssl` (on PHP 8.4+, `imap` comes from PECL), or Docker
- A domain with HTTPS
- A UPI account that emails a DKIM-signed alert for each payment (defaults are for FamPay)
- A mailbox with IMAP and an app password (defaults are for Gmail)

## 1. Get the code and configure it

```sh
git clone https://github.com/vishalbytez/FamPay-Payment-Gateway.git
cd FamPay-Payment-Gateway
cp config.example.php config.php
```

Fill in the first block of `config.php`. Make the two random values with:

```sh
php -r "echo bin2hex(random_bytes(24)), PHP_EOL;"
```

For Gmail, turn on 2-Step Verification and create an [app password](https://myaccount.google.com/apppasswords).

## 2a. Docker

```sh
sudo chgrp 33 config.php && chmod 640 config.php   # 33 is www-data in the container
docker compose up -d --build
```

This runs the web server on `127.0.0.1:8080` and the worker. Put an HTTPS reverse proxy in front and set `base_url` to the public address. For a local try, use `http://localhost:8080`.

## 2b. Without Docker

Point the web server at **`public/` only**. The user that runs PHP must be able to read `config.php` and write to `data/`.

Nginx:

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

Apache: set `public/` as the document root and enable `mod_rewrite`.

Cron, as the same user as PHP:

```cron
* * * * * php /var/www/upi/bin/worker.php >> /var/log/upi-gateway.log 2>&1
```

## 3. First payment

1. Open `/admin` and sign in with `dashboard_password`.
2. **Verification → Test mailbox connection.**
3. **Payments → New payment link**, for ₹1.
4. Pay the exact amount shown.
5. Within a minute or two the payment turns **Paid**. If not, the alert log says why.

## MySQL

Set `db_dsn`, `db_user` and `db_password`. Tables are created on the first request.

## Updating

`git pull` (with Docker, then `docker compose up -d --build`). Back up `config.php` and the database first.
