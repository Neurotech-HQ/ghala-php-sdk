# Changelog

This project follows [semantic versioning](https://semver.org).

## 0.1.0

First release.

- A base URL that is not https is refused, except for localhost.
- A client holds the key outside the object, so `var_export`, an array cast and `serialize` cannot show it. A client cannot be serialized or cloned.
- A key with a space, a newline or another character that could break a header is refused.
- The SDK refuses an answer larger than 10 MB, and sets TLS verification and the allowed protocols itself.
- Typed answers (`SendResult`, `Message`, `Contact`, ...) that also read as arrays, with `meta` for request id, replay flag and rate limit.
- Messages: send on any channel, get, list and walk every page, list templates.
- One-time codes: send, resend, verify.
- Contacts: create or merge, import, get, list, update, delete.
- Wallet: balance and ledger.
- Webhook signature check.
- Spec snapshot, a drift check against the monorepo's `openapi.yaml`, and an offline contract test.
- Sandbox tests for sends, replays, errors, contacts, OTP and the wallet.
- Laravel service provider, facade and config.
- Idempotency key on every send, reused on retry.
- Errors by `errorCode()` and `retryable()`, retries only when safe.
