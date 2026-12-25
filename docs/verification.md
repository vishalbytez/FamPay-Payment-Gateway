# How a payment is verified

1. Each open payment gets a unique amount by adding 1 to 99 paise. Your price of ₹499 becomes ₹499.01, ₹499.02 and so on.
2. The customer pays that exact amount to your UPI ID.
3. Your provider emails an alert.
4. The worker reads unread mail from the alert sender, once a minute.
5. The alert is accepted only if all of these hold:
   - From is exactly the alert sender
   - To is your address
   - your mail server's first `Authentication-Results` header shows a DKIM pass for the provider's domain
   - the amount matches one open payment
   - the email was sent during that payment's session
   - the UTR was never used
6. The payment becomes paid and the webhook is sent.

Refused emails stay unread and are listed under **Admin → Verification** with the reason. To check one by hand, paste its headers and text into the email tester.

If money arrived but no alert did, mark the payment paid from its page after checking your UPI app.

This relies on the provider's email wording and signing. If the provider changes them, adjust `amount_pattern`, `alert_sender` or `dkim_domain`.
