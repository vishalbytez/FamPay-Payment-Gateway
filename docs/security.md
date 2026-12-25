# Security

## What is in place

- Only `public/` is served
- API keys: random, stored as hashes (the main key lives in `config.php`), revocable
- Admin: password with lockout, HttpOnly SameSite=Strict session cookie, CSRF tokens, idle timeout, activity log
- Staff and developer accounts with hashed passwords; roles are enforced on the server
- Password asked again to mark a payment paid or change where money and alerts go
- Mailbox password saved from the panel is encrypted
- Webhooks are signed; redirects are not followed
- Output is escaped; CSV cells cannot run formulas

## Your part

- Use HTTPS
- Use long random secrets and keep `config.php` private and out of git
- Back up `data/` or your database
- Behind a reverse proxy, all visitors can share one IP address. Then the lockout and the service page limit apply to everyone together. Configure your proxy and web server to pass the real client address.

## Limits

- Anyone with a checkout link can see that payment
- Public service pages let visitors open payments, and many visitors from many addresses could use up the 99 slots for one price
- The admin panel has no two-factor login
- Developers can create API keys, which can create and cancel payments, and can make the server call a webhook address they enter. Give the role only to people you trust
- This is not a bank or a licensed payment aggregator; check the rules that apply to your business

Report a security problem to the maintainer privately, not in a public issue.
