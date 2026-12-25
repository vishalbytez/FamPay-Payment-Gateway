# API reference

Base URL is your gateway address. Send `Authorization: Bearer <key>` with every request, from your server only. Every key has full access to the API.

## Payment object

```json
{
  "id": "a5677a5585123fdd6e4bab5f973af74c",
  "reference": "ORDER-7",
  "amount": "499.00",
  "pay_amount": "499.01",
  "status": "pending",
  "utr": null,
  "expires_at": 1798191782,
  "checkout_url": "https://pay.example.com/pay/a5677a5585123fdd6e4bab5f973af74c"
}
```

`status` is `pending`, `paid`, `expired` or `cancelled`. `amount` is your price; `pay_amount` is what the customer pays.

## Create a payment — `POST /api/payments`

| Field | Required | Notes |
| :--- | :---: | :--- |
| `amount` | yes | 1 to 100000, two decimals |
| `reference` | yes | Your order ID, up to 100 characters |
| `customer` | | Name |
| `callback_url` | | Webhook address |
| `return_url` | | Where the customer goes afterwards |

```sh
curl -X POST https://pay.example.com/api/payments \
  -H "Authorization: Bearer $KEY" \
  -d '{"amount": 499, "reference": "ORDER-7"}'
```

Returns `201`. The same open reference and amount returns the same payment.

PHP:

```php
$ch = curl_init('https://pay.example.com/api/payments');
curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER => ["Authorization: Bearer $key", 'Content-Type: application/json'],
    CURLOPT_POSTFIELDS => json_encode(['amount' => 499, 'reference' => 'ORDER-7']),
    CURLOPT_RETURNTRANSFER => true,
]);
$payment = json_decode(curl_exec($ch), true);
header('Location: ' . $payment['checkout_url']);
```

Node:

```js
const res = await fetch('https://pay.example.com/api/payments', {
  method: 'POST',
  headers: { Authorization: `Bearer ${key}`, 'Content-Type': 'application/json' },
  body: JSON.stringify({ amount: 499, reference: 'ORDER-7' }),
});
const payment = await res.json();
```

Python:

```python
import requests
payment = requests.post('https://pay.example.com/api/payments',
    headers={'Authorization': f'Bearer {key}'},
    json={'amount': 499, 'reference': 'ORDER-7'}).json()
```

## List — `GET /api/payments`

Query: `status`, `reference`, `limit` (1 to 100, default 20), `offset`. Returns `{"data": [...], "limit": 20, "offset": 0}`, newest first.

## Get one — `GET /api/payments/{id}`

## Cancel — `POST /api/payments/{id}/cancel`

Only for `pending` payments.

## Health — `GET /api/health`

```json
{"ok": true, "worker_last_run": 1798191000, "worker_last_error": null}
```

`ok` is false if the worker has not run for 3 minutes or its last run failed.

## Errors

`{"error": "message"}` with: `400` bad JSON, `401` wrong key, `404` not found, `409` cannot cancel, `422` invalid field, `503` all 99 slots for that amount are busy.
