# Admin guide

Open `/admin`. All screenshots use demo data.

## Sign in

One password, `dashboard_password`. Five wrong tries from one address lock it for 15 minutes. Sessions end after two idle hours.

![Sign in](screenshots/login.png)

## Home

Today's and 30-day totals, success rate, open payments, a 14-day chart and recent payments. A red banner means the worker is not running.

![Home](screenshots/dashboard.png)

Dark theme:

![Dark theme](screenshots/dashboard-dark.png)

## Payments

Create a payment link, search by reference, customer or UTR, filter by status and export CSV.

![Payments](screenshots/payments.png)

## Payment details

- **Mark as paid:** for when money arrived but the alert did not. Needs the UTR and your password. Check your UPI app first.
- **Cancel payment:** for open payments.
- **Send webhook again:** for paid payments with a webhook address.

![Payment details](screenshots/payment-detail.png)

## Verification

Worker status, mailbox test, the rules in force, an email tester that approves nothing, and the log of accepted and refused alerts.

![Verification](screenshots/verification.png)

## Services

Add a product with a fixed price, or leave the price blank so the customer chooses. Each gets a page at `/s/<name>` that you can share. One address can hold three open payments at a time.

A service page only collects the payment. It does not notify your site or deliver anything, so watch **Payments** (or poll the API) and fulfil the order.

![Services](screenshots/services.png)

| Service page | Checkout |
| :---: | :---: |
| <img src="screenshots/service-page.png" width="300" alt="Service page"> | <img src="screenshots/checkout.png" width="300" alt="Checkout"> |

## Developers

Create and revoke API keys (a key is shown once), ping your webhook address and see deliveries.

![Developers](screenshots/developers.png)

## Settings

Branding, payment, mailbox and verification settings. A blank field keeps its value.

![Settings](screenshots/settings.png)

## Activity

Sign-ins, failed passwords and every admin change, with IP address.

![Activity](screenshots/activity.png)
