# Owner notifications

Set these under **Admin → Settings → Notifications**, tick the events, then press **Send test notification**.

![Settings](screenshots/notifications.png)

## Events

| Event | Sent when |
| :--- | :--- |
| `payment.paid` | A payment is received, automatically or by hand |
| `alert.refused` | A payment alert email is refused (at most every 15 minutes) |
| `worker.error` | The worker fails to read the mailbox |
| `security` | Settings or users change, or sign-in locks after 5 wrong passwords |

The worker sends them, so allow about a minute. It cannot report that it has stopped entirely; monitor `GET /api/health` for that.

## Email

Enter the **owner email**. With Gmail you need nothing else: the alert mailbox and its app password are used to send. For another provider, set the SMTP host, port (465, or 587 with STARTTLS), user, password and From address.

## Webhook

Enter the **owner webhook URL**.

- **Discord:** Channel settings → Integrations → Webhooks → Copy URL
- **Slack:** an Incoming Webhook URL
- **Your own server:** receives `{"event": "...", "title": "...", "message": "...", "sent_at": 0}`, signed like [payment webhooks](webhooks.md)

Failed sends are retried up to 5 times and listed under **Recent notifications**.

This is separate from the `callback_url` of a payment, which tells your shop that an order is paid.
