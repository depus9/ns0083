# Afterpay Checkout — Design

Date: 2026-12-22 · Branch: `feature/afterpay` (off `dev`)

## Intent

AquaVault, an Australia-only store charging in AUD, wants customers to be able to pay with Afterpay (four instalments) at checkout. The integration goes straight to Afterpay with the store's own Afterpay merchant account. It does not go through Stripe, which is ruled out for this.

## Goals

- Afterpay appears as a payment option at checkout when it is configured, switched on, and the order total is within the merchant's Afterpay limits.
- A customer who picks it is sent to Afterpay's hosted page to approve. When they come back, the payment is captured in full and the order is created as Processing and invoiced, the same way the built-in Stripe method does it.
- Store staff configure it in admin under Sales → Payment Methods → Afterpay.

## Non-goals (first version)

- Refunds from Bagisto admin. Staff refund in the Afterpay merchant portal and record a manual refund in Bagisto if they want one.
- "Or 4 payments of $X" messaging on product, cart or checkout pages.
- Deferred capture (authorise at checkout, capture on shipment).
- Afterpay's popup or express checkout, and any change to the checkout page's JavaScript or the theme build.
- Dispute webhooks.

## Anti-goals

- A customer charged with no order in Bagisto.
- A customer charged twice, or two orders for one checkout, for example from refreshing the return page or double-clicking.
- An order whose total differs from what Afterpay charged.
- A new composer dependency.

## Constraints

- A new package at `packages/AquaVault/Afterpay`, with namespace `AquaVault\Afterpay\`, following Bagisto package conventions (`bagisto-package-development`, `bagisto-payment-method-development`, `bagisto-coding-standards`).
- English language files only (`Resources/lang/en`), like the AquaVault Theme package. Do not add 23 locales.
- Use Laravel's `Http` client. Do not use the Afterpay SDK or any other new dependency.
- Wiring: a PSR-4 entry in the root `composer.json` (src and tests), a provider in `bootstrap/providers.php` after the existing AquaVault provider, and a testsuite in `phpunit.xml` next to the "AquaVault Feature Test" suite. No Concord registration, because the package adds no models.
- Must work on MySQL, MariaDB and PostgreSQL. The package adds no migrations.
- Octane: keep no per-request state on singletons.

## Approaches considered

1. **Redirect to Afterpay's hosted page — chosen.** The server creates an Afterpay checkout and redirects the customer to `redirectCheckoutUrl`. Afterpay sends them back to a store route, where the server captures and places the order. This mirrors `Webkul\Stripe` (redirect → success/cancel controller, order placed after payment), so the tested order and invoice code can be followed. Nothing is charged unless the customer returns.
2. Afterpay popup (`afterpay.js`) on the checkout page. Rejected: it needs the same server calls plus checkout JavaScript and theme rebuilds, for a cosmetic gain.
3. A third-party Afterpay PHP library. Rejected: it adds a dependency that needs approval, such libraries often lag the API, and the API is only a few calls.

## Afterpay API (v2) used

Verified against developers.cash.app on 2026-12-22. Re-check against the sandbox while building.

- Hosts: sandbox `https://global-api-sandbox.afterpay.com`, production `https://global-api.afterpay.com`.
- Auth: HTTP Basic with Merchant ID as the username and Secret Key as the password. A `User-Agent` header is required, in the form `AquaVaultAfterpay/1.0.0 (Bagisto/<version>; PHP/<version>; <MerchantId>) <APP_URL>`. Send `Accept: application/json` and `Content-Type: application/json`.
- `POST /v2/checkouts`: send `amount {amount: "123.45", currency: "AUD"}`, `consumer` (email required, plus given names, surname and phone), `billing`, `shipping` (AU: `area1` = suburb, `region` = state), `items`, `shippingAmount`, `taxAmount`, `discounts`, `merchantReference`, and `merchant.redirectConfirmUrl` / `merchant.redirectCancelUrl`. The response has `token`, `expires` and `redirectCheckoutUrl`. It returns 422 `unsupported_payment_type` when the amount is outside the limits.
- Return: the customer arrives at the confirm URL with `?status=SUCCESS&orderToken=<token>`, or at the cancel URL with `status=CANCELLED`.
- `POST /v2/payments/capture` with `{token}`. The response has `id` (the Afterpay order id), `status` `APPROVED`|`DECLINED`, `paymentState` and `originalAmount`. It is idempotent per token: a second call returns the existing payment. It must happen within 180 minutes of creating the checkout. Timeouts are 10 s to connect and 70 s to read.
- `POST /v2/payments/{id}/refund` with `{amount, requestId, merchantReference}`. This is used **only** for the automatic refund described below.
- `GET /v2/configuration` returns `minimumAmount` (may be absent) and `maximumAmount`. The docs also mention `/v2/platform/configuration`; confirm which one works in the sandbox. Afterpay suggests calling it about once a day.

## Design

### Admin settings (`sales.payment_methods.afterpay`, per channel)

Active, Title (default "Afterpay"), Description (default "Pay in 4 interest-free instalments"), Sandbox (yes/no), Merchant ID, Secret Key (a password field), Sort order. The config goes into `core` from the package's `Config/system.php`, as the Theme package does. Defaults go into `payment_methods` from `Config/payment-methods.php`, as Stripe does, with `active` defaulting to false.

### Payment class (`AquaVault\Afterpay\Payment\Afterpay`, code `afterpay`)

- `getRedirectUrl()` returns the package's redirect route.
- `isAvailable()` requires the parent check, both credentials present, the cart currency AUD, and the cart's grand total within the cached limits. If the limits are unknown because the configuration call failed, show the method and let checkout creation fail gracefully.
- `getImage()` uses an Afterpay logo bundled with the package, unless admin uploads one.

### Afterpay API client (`AquaVault\Afterpay\Services\AfterpayClient` or similar)

A thin wrapper over the `Http` client with sandbox/production host selection, auth and headers. It exposes `createCheckout`, `capture`, `refund` and `limits()`. `limits()` caches the configuration response per mode and Merchant ID for 24 hours.

### Checkout flow (controller and routes under `/afterpay`, `web` + `cart.buy_now` middleware like Stripe)

1. **`GET afterpay/redirect`.** Load the cart, then:
   - If the cart is missing or empty, send the customer back to the cart with an error.
   - If sign-in is required, send them to onepage checkout.
   - Otherwise create the Afterpay checkout from the cart.
   - Store `{token → cart_id, base_grand_total}` in the cache for 3 hours. Afterpay has no metadata field to carry them, so the cache holds them.
   - Redirect to `redirectCheckoutUrl`. On an API error, go back to the cart with a friendly message, and log the error.
2. **`GET afterpay/confirm?orderToken=…&status=SUCCESS`**
   - Look up the token in the cache. If it is unknown or expired, go back to the cart with an error and capture nothing.
   - Take `Cache::lock('afterpay.order.'.$cartId)`, so one request at a time handles a given cart.
   - If an order already exists for the cart (a refresh or a double return), show its success page.
   - Reload the cart and collect totals. If the cart is inactive, or its `base_grand_total` differs from the stored total, go back to the cart with "your cart changed" and capture nothing.
   - Capture. If the result is `DECLINED`, return to the cart with "Afterpay declined the payment".
   - If the result is `APPROVED`, create the order from `OrderResource` and set it to Processing. Invoice it and record an order transaction with `transaction_id` = the Afterpay order id and `payment_method` = `afterpay`. Store the Afterpay order id, token and status in the order payment's `additional`. Deactivate the cart and redirect to `shop.checkout.onepage.success`.
   - If anything throws **after** an approved capture, refund the captured amount through the API, log the incident, and send the customer back to the cart with "payment was refunded, please try again". If that refund also fails, log it at critical level with the Afterpay order id so staff can refund by hand.
   - *(Builder's call.)* If capture times out, drops the connection or returns a 5xx, the outcome is unknown. Retry the capture once; it is idempotent per token, so a second call returns the existing payment. If it is still unknown, keep the cache entry and show "we couldn't confirm your Afterpay payment yet — please refresh this page". Refreshing re-runs the confirm step on the same token. Forget the token only once an order exists, or once the payment is declined or refunded.
3. **`GET afterpay/cancel`.** Return to the cart with "Afterpay payment was cancelled". Nothing is captured.

### Customer-facing text

All strings go in `afterpay::app.*` in `Resources/lang/en/app.php`.

## Testing

Pest feature tests in `packages/AquaVault/Afterpay/tests/Feature`, with `Http::fake()` for Afterpay:

- Availability: hidden when inactive, missing credentials, outside the limits, or non-AUD; shown inside the limits.
- The redirect creates a checkout with the correct amount and redirect URLs, and sends the customer to Afterpay.
- Confirm when approved: one order, Processing, invoiced, with a transaction recorded and the cart deactivated.
- Confirm repeated: still one order and one capture call.
- Confirm when declined, cancelled, or with an unknown token: no order.
- Confirm after the cart changed: no capture and no order.
- Order creation fails after capture: a refund call is made and there is no order.
- Admin settings page lists the Afterpay fields.

## Left to the builder

Class and file names inside the package, the exact layout of the checkout payload, the mapping from cart addresses to Afterpay's contact shape, rounding to two decimals, the logo asset, and the log channel and wording.

## Decisions after review

- **Charged, no order (worker dies between capture and order creation): accepted risk for v1.** No reconciliation job. Every approved capture is logged with the Afterpay order id, token and cart id before order creation, so staff can match a complaint to a payment and refund it in the Afterpay portal.
- **No sandbox credentials yet.** Build and test against `Http::fake()` using the documented shapes; use `GET /v2/configuration` for limits. A manual sandbox pass (configuration endpoint, AU address mapping, full checkout) is a **release blocker** the merchant runs before going live.
