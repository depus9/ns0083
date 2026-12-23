# Zip Pay Checkout — Design

## Intent

AquaVault already offers Afterpay. Zip (Zip Pay and Zip Money) is the other buy-now-pay-later option Australian shoppers expect. Add it as a second payment method at checkout, built the same way as Afterpay: the customer approves on Zip's hosted page, comes back, and the order is placed only once the money is taken.

## Goals

- A "Zip" payment method on the storefront checkout, AUD carts only.
- Admin settings under Configure → Sales → Payment Methods: on/off, title, description, logo, sandbox, API key, optional minimum and maximum order amount, sort order.
- No order without a successful charge, and no charge without an order: a charge whose order cannot be saved is refunded automatically; a failed refund is logged critically for staff.

## Non-goals

- Admin refunds, partial captures, authorise-then-capture, tokenisation, express checkout.
- Zip messaging or widgets on product, cart or category pages.
- Webhooks: Zip documents none for this flow.

## Anti-goals

- Charging a customer twice, or charging without placing an order.
- Slowing checkout for other payment methods: Zip has no limits endpoint, so availability makes no network call.
- Coupling to the Afterpay package: each stands alone.

## Constraints (from developers.zip.co/v2, read 2026-12-23)

- Hosts: sandbox `https://sand.merchant-api.com/merchant`, production `https://merchant-api.com/merchant`.
- Headers on every call: `Authorization: Bearer <api key>`, `Zip-Version: 2021-08-25`, JSON.
- `POST /checkouts` → `{id, uri}`; same `order.reference` + `order.amount` returns the same checkout. Items (types `sku`, `shipping`, `tax`, `discount` negative) must sum to the order amount. `config.redirect_uri` is required; `metadata.platform` for platform integrations. Shopper phone is digits only.
- Return: `redirect_uri?result=Approved|Declined|Referred&checkoutId=co_…`. Declined and Referred both mean "choose another payment method". Match case-insensitively; any other or missing result is a cancel.
- `POST /charges` with `authority {type: checkout_id, value}`, `reference`, `amount`, `currency`, `capture: true`, within 15 minutes of approval, never above the checkout amount. Success states: `approved`, `captured`, `authorised`.
- `POST /refunds` with `charge_id`, `reference`, `reason`, `amount`.
- Transactional calls (`/charges`, `/refunds`) need an `Idempotency-Key`, and a retry must reuse it. Zip's recommended retry schedule: timeouts 20s, then 10s, 5s, 5s with waits of 10s, 5s, 5s (60s total).
- Errors: JSON `{code, message, items}`; 4xx is a rejection, 5xx is Zip's fault.
- Go-live needs Zip certification against a test site, then production keys.

## Approaches

1. **Separate package mirroring Afterpay (picked).** `packages/AquaVault/ZipPay`, its own client, controller and tests. Proven shape, no risk to Afterpay. Costs some duplicated controller logic.
2. **Shared BNPL base extracted from Afterpay.** Less duplication, but reworks merged, reviewed money code and couples the two packages. Rejected.
3. **Through a gateway (Stripe, Adyen).** Zip is reachable via partners, but the store uses neither; rejected, as for Afterpay.

## Design

- Payment code `zip`, translation namespace `zip`, routes `zip.redirect` and `zip.return` under `/zip`, middleware `web`, `cart.buy_now`.
- **Availability:** active, API key set, cart and base currency AUD, base grand total within the optional min/max settings (blank means no limit).
- **Redirect:** same guards as Afterpay; creates the checkout with an `order.reference` of the cart id plus a random suffix, so every attempt is a new checkout and a new charge key (a reused checkout could replay an earlier, already-refunded charge), caches `zip.checkout.{checkoutId}` → cart id and base grand total for 3 hours, sends the customer to `uri`.
- **Return:** `Approved` → charge under a per-cart lock; `Declined`/`Referred` → back to cart with "choose another method"; anything else → cancelled. Re-totals the cart and refuses to charge if the total changed. The charge uses an `Idempotency-Key` derived from the checkout id (a UUID-shaped slice of `sha256("charge:" + checkoutId)`), so a returning customer or a retry gets the same charge. Charge retried on timeout/5xx per Zip's schedule; if still unanswered → critical log, "unconfirmed" message, checkout kept. 4xx → payment failed, checkout forgotten. On success: order created processing, invoiced, transaction recorded with the charge id; on failure after the charge → refund with an `Idempotency-Key` derived the same way from `"refund:" + checkoutId`; refund failure → critical log and a `refund_pending` mark that blocks further charging.
- Order payment `additional`: `zip_charge_id`, `zip_checkout_id`, `zip_receipt_number`, `zip_state`.

## Left to the builder

Exact timeouts per attempt in tests (use the `Sleep` facade so tests fake the waits), lock TTL above the 60s retry window, logo artwork (a plain generic SVG wordmark).

## Release blockers

Sandbox pass with real Zip keys to confirm: host URLs, Zip-Version, the redirect `result` casing, refund `reference` field, amount types, whether an item `amount` is a unit price (assumed) or a line total, and what a 409 on `/charges` means (treated as "still in progress" and retried). If production runs under Octane/Swoole, `max_execution_time` must exceed the 120s worst case of a fully retried charge plus refund (the same applies to Afterpay). Then Zip certification.
