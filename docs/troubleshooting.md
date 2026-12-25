# Troubleshooting

| Problem | Try |
| :--- | :--- |
| "The gateway is not set up" | Read the PHP error log. Usually `config.php` is missing, unreadable or has a short secret |
| "The worker has never run" | Add the cron line, or check `docker compose logs worker` |
| "The PHP imap extension is not installed" | Install `php-imap` and restart PHP |
| "IMAP connection failed" | Check the address, app password and that IMAP is allowed |
| Paid but still open | Verification → alert log. Make sure the alert email is unread |
| "no passing DKIM signature" | The log names the domain that did sign. Set `dkim_domain` only if it is really your provider |
| "it was not addressed to …" | Set the alert recipient to the address in the email's To line |
| "no open payment has this amount" | The customer paid a different amount or paid too late. Confirm in your UPI app, then mark it paid |
| No notification arrives | Settings → Send test notification shows the error. Check the worker is running |
| API returns 401 with a correct key | Your web server is dropping the `Authorization` header |
| Webhook "no answer" | The address must be reachable from the gateway server |
| "All payment slots … are busy" | Wait a few minutes; slots free up after expiry |
