# Paymenter extension

The same gateway as a [Paymenter](https://paymenter.org) 1.5.8+ extension. It does not need the standalone server, `config.php` or an API key.

## Install

Needs the PHP `imap` extension.

```sh
sh paymenter/install.sh /path/to/paymenter   # from the repository root
cd /path/to/paymenter
chown -R www-data:www-data extensions/Gateways/UpiManual
```

Register the commands in Paymenter's `routes/console.php`:

```php
if (class_exists(\Paymenter\Extensions\Gateways\UpiManual\Console\ProcessFamPayEmails::class)) {
    app(\Illuminate\Contracts\Console\Kernel::class)->registerCommand(
        app(\Paymenter\Extensions\Gateways\UpiManual\Console\ProcessFamPayEmails::class)
    );
    app(\Illuminate\Contracts\Console\Kernel::class)->registerCommand(
        app(\Paymenter\Extensions\Gateways\UpiManual\Console\ExpireUpiPayments::class)
    );
}
```

Add to cron:

```cron
* * * * * cd /path/to/paymenter && php artisan upi:process-fampay-emails >> /var/log/upi-fampay.log 2>&1
* * * * * cd /path/to/paymenter && php artisan upi:expire-payments >> /dev/null 2>&1
```

Run `php artisan optimize:clear`, then enable **UPI Manual** under **Admin → Extensions → Gateways** and fill in the UPI ID, mailbox address and app password. Everything else has a default.

The extension has its own read-only dashboard (not the standalone admin panel) at `/upi-manual/dashboard` for staff with the **View Invoices** permission.

To update, pull the repository and run `install.sh` again. How approval works: [logics.md](UpiManual/logics.md).
