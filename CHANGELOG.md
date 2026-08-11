# Changelog

All notable changes to the Nexera Pay PrestaShop module will be documented in
this file. Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/).

## [1.0.0] - 2026-08-09

### Added
- Initial public release.
- Payment option registered via `hookPaymentOptions` (PrestaShop 1.7.6+ / 8.x).
- Mobile Money support: M-Pesa (Vodacom), Airtel Money, Orange Money, Afrimoney.
- Card support: Visa / Mastercard via Cybersource-backed Nexera Pay hosted checkout.
- HMAC-SHA256 request signing (`X-Nexera-Key` / `X-Nexera-Timestamp` / `X-Nexera-Signature`).
- Webhook receiver with signature verification (`t=<ts>,v1=<hex>` format) and
  replay-window enforcement (300s).
- Idempotent webhook handler: safe against Nexera retries.
- Admin configuration UI (French): enabled toggle, test/live mode, API key,
  API secret, webhook secret, allowed MM operators, allowed currencies.
- Multi-currency: USD and CDF.
- Persistent transaction table `ps_nexerapay_transaction` with reference,
  payment ID, method, amount, currency, status, timestamps.
- Admin order details block via `hookDisplayAdminOrder` /
  `hookDisplayAdminOrderMainBottom`.
- French translations shipped by default (`translations/fr.php` +
  `Modules.Nexerapay.Shop` / `Modules.Nexerapay.Admin` domains).
- RFC 7807 (`application/problem+json`) error mapping in the HTTP client.
- Automatic retries on transient errors (HTTP 429 / 5xx) with linear backoff.

### Known limitations
- Sandbox base URL currently mirrors the production URL — pending confirmation
  from the Nexera team (see `TODO(auth)` in `classes/NexeraApi.php`).
- No refund flow yet — planned for 1.1.0.
- No partial-capture flow — planned for 1.2.0.
