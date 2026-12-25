# Webhooks

When a payment with a `callback_url` is paid, the gateway sends a `POST`:

```json
{"event": "payment.paid", "payment": {"id": "…", "reference": "ORDER-7", "amount": "499.00", "pay_amount": "499.01", "status": "paid", "utr": "…", "expires_at": 1798191782}}
```

The **Send ping** button in the panel sends `{"event": "ping", "sent_at": …}`.

## Verify every request

Headers: `X-Gateway-Timestamp` and `X-Gateway-Signature`, an HMAC-SHA256 of `timestamp.body` using `webhook_secret`.

```php
$body = file_get_contents('php://input');
$time = $_SERVER['HTTP_X_GATEWAY_TIMESTAMP'] ?? '';
$sig  = $_SERVER['HTTP_X_GATEWAY_SIGNATURE'] ?? '';
if (abs(time() - (int) $time) > 300 || !hash_equals(hash_hmac('sha256', "$time.$body", $secret), $sig)) {
    http_response_code(401);
    exit;
}
```

```js
const crypto = require('crypto');
function valid(rawBody, time, signature, secret) {
  const expected = crypto.createHmac('sha256', secret).update(`${time}.${rawBody}`).digest('hex');
  return Math.abs(Date.now() / 1000 - time) < 300
    && signature.length === expected.length
    && crypto.timingSafeEqual(Buffer.from(signature), Buffer.from(expected));
}
```

Then check `reference` and `amount` against your order. A webhook can arrive more than once, so deliver each order only once.

## Retries

Any non-2xx answer (redirects included) is retried with growing gaps, up to 10 attempts.
