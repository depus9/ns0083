# Zip Pay Checkout Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add Zip as a redirect payment method for AUD carts, in its own package, placing the order only after a successful charge.

**Architecture:** `packages/AquaVault/ZipPay` mirrors `packages/AquaVault/Afterpay`: a `Payment` class for availability, a `ZipClient` HTTP service, and a `ZipController` with `redirect` and `return` actions. Pending checkouts live in the cache; the charge and order run under a per-cart lock.

**Tech Stack:** Laravel 13 HTTP client, Cache locks, `Sleep` facade, Pest 5 with `Http::fake`.

**Spec:** docs/superpowers/specs/2026-12-23-zip-pay-checkout-design.md

## Global Constraints

- Namespace `AquaVault\ZipPay`, payment code `zip`, translation namespace `zip`, routes `zip.redirect` and `zip.return` under prefix `zip`, middleware `['web', 'cart.buy_now']`.
- Hosts: sandbox `https://sand.merchant-api.com/merchant`, production `https://merchant-api.com/merchant`; headers `Authorization: Bearer`, `Zip-Version: 2021-08-25`.
- Currency `AUD` only; amounts sent as numbers rounded to 2 decimals.
- English lang file only (AquaVault rule); no dependency changes; project code style (docblock on every member, no comments in bodies, multiline multi-clause conditions, `// ====` test banners); Pint clean.

## Review Focus

- Customer returns twice, or a retry hits Zip again → one charge (same Idempotency-Key) and one order.
- Cart total changed between redirect and return → no charge.
- Charge never answered after all retries → no order, checkout kept, critical log.
- Order save fails after charge → refund sent with its own Idempotency-Key; refund failure → refund_pending blocks re-charging.
- `result` arrives as `approved` lowercase or missing → handled case-insensitively / as cancel.

---

### Task 1: Package, settings and availability

**Files:** Create `packages/AquaVault/ZipPay/{composer.json, src/Providers/ZipPayServiceProvider.php, src/Config/payment-methods.php, src/Config/system.php, src/Payment/Zip.php, src/Resources/lang/en/app.php, src/Resources/assets/images/zip.svg, src/Routes/web.php, tests/ZipPayTestCase.php}`. Modify `composer.json` (PSR-4 src + tests), `bootstrap/providers.php`, `phpunit.xml` (suite "AquaVault ZipPay Feature Test"), `tests/Pest.php`. Tests: `tests/Feature/ZipSettingsTest.php`, `tests/Feature/ZipAvailabilityTest.php`.

**Produces:** `Zip::isAvailable(): bool`, `Zip::hasValidCredentials(): bool` (api_key set), `Zip::getRedirectUrl()` → `route('zip.redirect')`; config fields `active, title, description, image, sandbox, api_key (password, required_if:active,1), minimum_order, maximum_order (number, optional), sort`.

- [ ] Tests: settings page shows `sales[payment_methods][zip][api_key]`; availability true for AUD within limits; false when off, no key, non-AUD cart or base, below minimum, above maximum; blank limits allow any total. No HTTP call is made by availability (`Http::assertNothingSent`).
- [ ] Run, see fail; implement; run, see pass; commit.

### Task 2: ZipClient

**Files:** Create `src/Services/ZipClient.php`, `src/Exceptions/ZipRejectedException.php` (`errorCode`), `src/Exceptions/ZipUnavailableException.php`. Test `tests/Feature/ZipClientTest.php`.

**Produces:** `createCheckout(Cart $cart): array` (`{id, uri}`), `charge(string $checkoutId, float|string $amount, string $reference): array`, `refund(string $chargeId, float|string $amount, string $reference, string $idempotencyKey): array`, `static idempotencyKey(string $purpose, string $checkoutId): string`.

- [ ] Tests: headers (Bearer, Zip-Version) and sandbox/live host; checkout payload shape (shopper names, digits-only phone, billing address, order reference = cart id, amount, AUD, items sum equals amount incl. shipping, tax and negative discount, `shipping.pickup` false with address or true without, `config.redirect_uri` = `route('zip.return')`, `metadata.platform`); charge body (`authority.type` `checkout_id`, `capture` true) and Idempotency-Key; charge retried on 5xx/connection with the same key up to 4 attempts and waits 10, 5, 5 s (faked `Sleep`); 4xx throws Rejected with code and is not retried; refund body and key.
- [ ] Run, see fail; implement; run, see pass; commit.

### Task 3: Redirect

**Files:** Create `src/Http/Controllers/ZipController.php` (`redirect`). Test `tests/Feature/ZipRedirectTest.php`.

- [ ] Tests: AUD cart goes to `uri` and caches `zip.checkout.{id}`; rejected checkout or missing `id`/`uri` → cart with `checkout-failed`; missing key → `provide-credentials`; other payment method or outside limits → `not-available`.
- [ ] Run, see fail; implement; run, see pass; commit.

### Task 4: Return

**Files:** Modify `ZipController` (`return`). Test `tests/Feature/ZipReturnTest.php`.

- [ ] Tests: approved → processing invoiced order with `zip_*` payment data and transaction; lowercase `approved` works; returning twice charges once; total changed → no charge; unknown checkout → `invalid-checkout`; Declined → `declined`, Referred → `referred`, other/missing → `cancelled`, none charged; unanswered charge → `unconfirmed`, critical log, checkout kept; rejected charge → `payment-failed`, checkout forgotten; unexpected state → warning + `payment-failed`; charge without id → critical + `unconfirmed`; order save fails → refund (`refunded`), refund fails → critical + `refund-pending`, later return does not charge; buy-now and guest carts; busy lock → `unconfirmed`.
- [ ] Run, see fail; implement; run, see pass; commit.

### Task 5: Verify

- [ ] `vendor/bin/pint --dirty --format agent`; `vendor/bin/pest packages/AquaVault --compact`; `vendor/bin/pest packages/Webkul/Shop/tests/Feature/Checkout packages/Webkul/Payment --compact`.
