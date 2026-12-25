# Gateway logic

This document describes the core logic, architecture, security features, and automated verification mechanism of the UPI Manual gateway for Paymenter.

## How Auto-Approval Works
1. The customer pays the exact amount, paise included
2. The UPI provider emails an alert
3. `upi:process-fampay-emails` runs every minute and reads unread mail from the alert sender
4. `EmailVerifier` checks From, To and the DKIM result; the time and UTR are checked too
5. The amount is matched to an open slot and the invoice is paid
6. The checkout polls `/upi-manual/status/{id}` and shows the paid screen

## The Paise-Offset Logic
- **The paise offset IS the payment identifier.** The exact amount (e.g., ₹100.03 vs ₹100.04) distinguishes payments. No manual UTR entry is needed.
- Up to 99 unique slots (paise offsets from 0.01 to 0.99) are available concurrently for each base amount to prevent conflicts under concurrent load.

## Security Features

| Feature | Implementation |
|---------|---------------|
| **Signed URLs** | `URL::temporarySignedRoute()` (HMAC-SHA256) — cannot be forged or replayed |
| **Verified alerts** | DKIM, sender, recipient, time and UTR checks |
| **Zero user input** | No text inputs. Fully automated, no manual buttons |
| **Paise-offset identification** | Unique amount (₹X.01–₹X.99) identifies each payment |
| **DB transaction + row locking** | `lockForUpdate()` prevents offset collision under concurrent load |
| **Per-IP slot limiting** | Configurable max concurrent sessions per IP prevents DoS |
| **Session-based rate limiting** | Second layer per invoice, immune to X-Forwarded-For spoofing |
| **IP-based rate limiting** | `throttle:3,1` middleware — 3 requests per minute per IP |
| **Server-side expiry** | Enforced on submission — client timer is UX only |
| **Amount integrity** | `unique_amount` read from DB only, never from request input |
| **Email isolation** | Dedicated Symfony Mailer SMTP transport — Paymenter mail config untouched |
| **IMAP duplicate prevention** | Emails marked read immediately after processing |
| **Exact amount matching** | IMAP auto-approval only triggers on exact paise match — no fuzzy matching |
| **CSRF protection** | All forms include `@csrf`, route uses `web` middleware |
| **Header injection prevention** | Client data sanitized before email composition |
