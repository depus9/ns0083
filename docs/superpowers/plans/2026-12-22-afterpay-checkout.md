# Afterpay Checkout Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Customers can pay with Afterpay at checkout through Afterpay's hosted redirect page, with the payment captured in full and the order placed when they return.

**Architecture:** A new package, `packages/AquaVault/Afterpay`. Its payment class shows Afterpay at checkout, a thin client wraps Afterpay's v2 API through Laravel's `Http`, and a controller handles redirect, confirm and cancel. The confirm step mirrors `Webkul\Stripe\Http\Controllers\StripeController::placeOrder()`: a cache lock per cart, a cart-total check, then order, invoice and transaction.

**Tech Stack:** Laravel 13, Bagisto 2.5 payment framework, Pest 5 with `Http::fake()`.

**Spec:** `docs/superpowers/specs/2026-12-22-afterpay-checkout-design.md`. Read it first. The API shapes and the flow decisions are there.

## Global Constraints

- Package path `packages/AquaVault/Afterpay`, namespace `AquaVault\Afterpay\`, tests namespace `AquaVault\Afterpay\Tests\`.
- English only: `src/Resources/lang/en/app.php`, namespace `afterpay`. Do not add the other 22 locales. Keys are kebab-case.
- No new composer dependencies. Use `Illuminate\Support\Facades\Http`.
- Payment code `afterpay`. Config key `sales.payment_methods.afterpay`.
- Route names: `afterpay.redirect`, `afterpay.confirm`, `afterpay.cancel`, under the URL prefix `afterpay`, with middleware `['web', 'cart.buy_now']`.
- Hosts: sandbox `https://global-api-sandbox.afterpay.com`, production `https://global-api.afterpay.com`. Auth is Basic (Merchant ID : Secret Key). Timeouts: connect 10 s, read 70 s.
- Currency AUD only. Amounts go out as strings with 2 decimal places (`number_format($v, 2, '.', '')`).
- Pending checkout cache key: `afterpay.checkout.{token}`, value `['cart_id' => int, 'base_grand_total' => string]`, TTL 10800 s. Order lock: `afterpay.order.{cartId}`, lock 30 s, block 10 s.
- AGENTS.md code style: member order, a docblock on every member, no comments inside method bodies, multi-clause conditions written multiline.
- Never edit `vendor/`, Webkul packages, or built theme assets.

## Review Focus

1. **The confirm URL arrives with `status` other than `SUCCESS`.** A customer who backs out can land there. Treat it as a cancel: no capture and no order. *(Task 5 test.)*
2. **The limits endpoint fails or times out.** Afterpay must still show at checkout, and checkout must not throw. *(Task 3 test.)*
3. **A cart total with more than 2 decimals, such as 10.005.** The checkout amount is sent rounded to 2 dp, and the stored total compares as the cart's own value, not the rounded one. *(Task 4 test.)*
4. **A cart without a shipping address** (virtual or downloadable items). The checkout payload omits `shipping` instead of sending nulls. *(Task 4 test.)*
5. **A buy-now cart**, which is inactive with `is_buy_now = 1`. The confirm step must still place the order, as Stripe's does. *(Task 5 test.)*

---

### Task 1: Package scaffold, wiring and admin settings

**Files:**
- Create: `packages/AquaVault/Afterpay/composer.json` (copy the shape of `packages/AquaVault/Theme/composer.json`)
- Create: `packages/AquaVault/Afterpay/src/Providers/AfterpayServiceProvider.php`
- Create: `packages/AquaVault/Afterpay/src/Config/payment-methods.php`, `src/Config/system.php`
- Create: `packages/AquaVault/Afterpay/src/Payment/Afterpay.php` (a minimal version here; Task 3 completes it)
- Create: `packages/AquaVault/Afterpay/src/Resources/lang/en/app.php`
- Create: `packages/AquaVault/Afterpay/tests/AfterpayTestCase.php`
- Modify: `composer.json` (add `AquaVault\\Afterpay\\` → `packages/AquaVault/Afterpay/src` under `autoload`, and `AquaVault\\Afterpay\\Tests\\` → `packages/AquaVault/Afterpay/tests` under `autoload-dev`), then run `composer dump-autoload`
- Modify: `bootstrap/providers.php` (add `AfterpayServiceProvider::class` immediately after `AquaVaultServiceProvider::class`)
- Modify: `phpunit.xml` (add a `<testsuite name="AquaVault Afterpay Feature Test">` for `packages/AquaVault/Afterpay/tests/Feature`, after the AquaVault Feature Test suite)
- Modify: `tests/Pest.php` (`uses(AfterpayTestCase::class)->in('../packages/AquaVault/Afterpay/tests');`)
- Test: `packages/AquaVault/Afterpay/tests/Feature/AfterpaySettingsTest.php`

**Interfaces:**
- Produces: `AfterpayTestCase extends Tests\TestCase` using `Webkul\Payment\Tests\Concerns\ProvidePaymentHelpers` and `Webkul\Admin\Tests\Concerns\AdminTestBench`.
- Produces: `afterpay` in `config('payment_methods')`: `class` Afterpay, `code` `afterpay`, `title` `Afterpay`, `description` `Pay in 4 interest-free instalments`, `active` false, `sandbox` true, `sort` 5.
- Produces: config fields `active`, `title`, `description`, `image`, `sandbox`, `merchant_id`, `secret_key` (`type: password`), `sort`. All are `channel_based`; `title` and `description` are also `locale_based`. Reuse the titles `admin::app.configuration.index.sales.payment-methods.{status,title,description,logo,sandbox,sort-order}`. Use `afterpay::app.admin.merchant-id` and `afterpay::app.admin.secret-key` for the two credentials. The section name and info are `afterpay::app.admin.title` / `afterpay::app.admin.info`.

- [ ] **Step 1: Write the failing test** `it('should list the afterpay settings under payment methods')`. Log in as admin, `GET route('admin.configuration.index', ['sales', 'payment_methods'])`, then `assertOk()` and `assertSeeText(trans('afterpay::app.admin.title'))`. Also `assertSee('sales[payment_methods][afterpay][merchant_id]', false)` and the same for `secret_key`. Confirm the exact field-name markup against an existing config test before relying on it.
- [ ] **Step 2: Run** `vendor/bin/pest packages/AquaVault/Afterpay/tests --compact`. Expected: FAIL (the suite or class is missing, or the text isn't found).
- [ ] **Step 3: Implement the files listed above.** The provider's `register()` merges `payment-methods.php` into `payment_methods` and `system.php` into `core`. `boot()` loads translations as `afterpay` and routes from `src/Routes/web.php`; create an empty routes file now. In this task `Afterpay::getRedirectUrl()` returns `''`; Task 3 replaces it.
- [ ] **Step 4: Run the test again.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: scaffold afterpay payment package with admin settings`.

### Task 2: Afterpay API client

**Files:**
- Create: `packages/AquaVault/Afterpay/src/Services/AfterpayClient.php`
- Create: `packages/AquaVault/Afterpay/src/Exceptions/AfterpayUnavailableException.php`, `AfterpayRejectedException.php`
- Test: `packages/AquaVault/Afterpay/tests/Feature/AfterpayClientTest.php`

**Interfaces:**
- Consumes: `Afterpay::getConfigData(string $field)` (inherited).
- Produces on `AfterpayClient`, constructed with `Afterpay $afterpay`:
  - `createCheckout(Cart $cart): array` returns `['token' => string, 'expires' => string, 'redirectCheckoutUrl' => string]`
  - `capture(string $token): array` returns the Afterpay Payment object (`id`, `status`, `paymentState`, `originalAmount`)
  - `refund(string $orderId, string $amount, string $requestId, string $merchantReference): array`
  - `limits(): ?array` returns `['minimum' => ?float, 'maximum' => float]`, or `null` if the call fails. Cache it for 86400 s under `afterpay.limits.{sandbox|live}.{merchantId}`.
- Errors: a connection failure or 5xx throws `AfterpayUnavailableException`. A 4xx throws `AfterpayRejectedException`, carrying `public readonly string $errorCode` from Afterpay's `errorCode`. `limits()` never throws.

- [ ] **Step 1: Write failing tests.** Use `Http::fake()` and `Http::assertSent()`, with config set by `$this->setConfig([...merchant_id => 'M1', secret_key => 'S1', sandbox => '1'])`:
  - `it('should create a checkout on the sandbox host with basic auth')`: the request goes to `https://global-api-sandbox.afterpay.com/v2/checkouts`, with header `Authorization` equal to `'Basic '.base64_encode('M1:S1')`, `amount.currency` equal to `AUD`, `merchant.redirectConfirmUrl` equal to `route('afterpay.confirm')`, `merchant.redirectCancelUrl` equal to `route('afterpay.cancel')`, and `merchantReference` equal to `(string) $cart->id`. It returns the token.
  - `it('should use the production host when sandbox is off')`
  - `it('should send a user agent naming the merchant')`: the `User-Agent` header contains `AquaVaultAfterpay/1.0.0` and `M1`.
  - `it('should treat a server error as afterpay being unavailable')`: a fake 503 throws `AfterpayUnavailableException`.
  - `it('should carry the afterpay error code on a rejection')`: a fake 422 `{errorCode: 'unsupported_payment_type'}` sets `errorCode` to `unsupported_payment_type`.
  - `it('should read and cache the order limits')`: two `limits()` calls make one request and return `['minimum' => 1.0, 'maximum' => 2000.0]`.
  - `it('should return no limits when the configuration call fails')`
- [ ] **Step 2: Run them.** Expected: FAIL (the class doesn't exist).
- [ ] **Step 3: Implement it.** Build one `Http::baseUrl()->withBasicAuth()->withUserAgent()->acceptJson()->connectTimeout(10)->timeout(70)` request. The checkout payload maps the cart's billing and shipping addresses to Afterpay contacts: `name`, `line1`, `line2`, `area1` = city, `region` = state, `postcode`, `countryCode`, `phoneNumber`. Omit `shipping` when the cart has no shipping address. Items carry `name`, `sku`, `quantity` and `price` Money. Also send `shippingAmount`, `taxAmount`, and `discounts` when the discount is above zero.
- [ ] **Step 4: Run them again.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: add afterpay api client`.

### Task 3: Checkout availability

**Files:**
- Modify: `packages/AquaVault/Afterpay/src/Payment/Afterpay.php`
- Test: `packages/AquaVault/Afterpay/tests/Feature/AfterpayAvailabilityTest.php`

**Interfaces:**
- Consumes: `AfterpayClient::limits()`.
- Produces: `Afterpay::isAvailable(): bool`, `hasValidCredentials(): bool`, `getRedirectUrl(): string` (returns `route('afterpay.redirect')`), `getTitle()`, `getDescription()` (config, falling back to `afterpay::app.title` / `afterpay::app.description`), and `getImage()` (the uploaded image via `Storage::url`, otherwise a logo shipped with the package).

- [ ] **Step 1: Write failing tests.** Each builds a cart with `createCartWithItems('afterpay')`, calls `Cart::setCart($cart)`, and reads `app(Afterpay::class)->isAvailable()`:
  - `it('should hide afterpay when it is switched off')`
  - `it('should hide afterpay without a merchant id and secret key')`
  - `it('should offer afterpay when the cart total is within the limits')`
  - `it('should hide afterpay when the cart total is above the maximum')`
  - `it('should hide afterpay when the cart total is below the minimum')`
  - `it('should offer afterpay when the limits cannot be read')` (Review Focus 2)
  - `it('should hide afterpay for a cart not in AUD')`
- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Implement it.** Check, in order: parent active, credentials present, `cart_currency_code === 'AUD'`, and `base_grand_total` within the limits when the limits are known.
- [ ] **Step 4: Run them again.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: offer afterpay at checkout within merchant limits`.

### Task 4: Redirect to Afterpay

**Files:**
- Create: `packages/AquaVault/Afterpay/src/Http/Controllers/AfterpayController.php`
- Modify: `packages/AquaVault/Afterpay/src/Routes/web.php`
- Modify: `packages/AquaVault/Afterpay/src/Resources/lang/en/app.php`
- Test: `packages/AquaVault/Afterpay/tests/Feature/AfterpayRedirectTest.php`

**Interfaces:**
- Consumes: `AfterpayClient::createCheckout()`, `Afterpay::hasValidCredentials()`.
- Produces: `AfterpayController::redirect(): RedirectResponse`. It puts `afterpay.checkout.{token}` in the cache, holding `cart_id` and `(string) $cart->base_grand_total`. Lang keys: `afterpay::app.response.provide-credentials`, `cart-not-found`, `checkout-failed`.

- [ ] **Step 1: Write failing tests:**
  - `it('should send the customer to afterpay to approve their cart')`: the response redirects to the faked `redirectCheckoutUrl`, and `Cache::get('afterpay.checkout.tok_1')` equals `['cart_id' => $cart->id, 'base_grand_total' => (string) $cart->base_grand_total]`.
  - `it('should bring the customer back to the cart when afterpay rejects the checkout')`: a fake 422 redirects to `shop.checkout.cart.index` with session `error` equal to `trans('afterpay::app.response.checkout-failed')`.
  - `it('should bring the customer back when credentials are missing')`
  - `it('should send the checkout amount rounded to two decimals')`: with the cart's `base_grand_total` at `10.005`, the sent `amount.amount` is `'10.01'`, and the cached `base_grand_total` is still `'10.005'` (Review Focus 3). Follow the Stripe test's approach to setting the cart total.
  - `it('should leave shipping out for a cart without a shipping address')`: the sent payload has no `shipping` key (Review Focus 4).
- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Implement** `redirect()`, following `StripeController::redirect()`: check credentials, check for a cart, check `requiresSignInToCheckout`, create the checkout, cache it, and redirect. Log the exception on failure. Show the customer only the translated message.
- [ ] **Step 4: Run them again.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: redirect customers to afterpay to approve payment`.

### Task 5: Confirm and cancel, the happy path

**Files:**
- Modify: `AfterpayController.php`, `Routes/web.php`, `lang/en/app.php`
- Test: `packages/AquaVault/Afterpay/tests/Feature/AfterpayConfirmTest.php`

**Interfaces:**
- Consumes: `AfterpayClient::capture()`, the cache entry from Task 4.
- Produces: `confirm(): RedirectResponse` and `cancel(): RedirectResponse`, plus `protected placeOrder(int $cartId, string $baseGrandTotal, array $payment): ?OrderContract`. The order payment's `additional` holds `afterpay_order_id`, `afterpay_token` and `afterpay_status`. The order transaction is created with `transaction_id` = the Afterpay `id`, `payment_method` = `afterpay`, and `status` = `paymentState`. Lang keys: `payment-success`, `cancelled`, `invalid-token`, `cart-changed`, `cart-processed`.

- [ ] **Step 1: Write failing tests:**
  - `it('should place a processing, invoiced order when afterpay approves the payment')`: with the cache entry seeded and capture faked as `{id: '100101', status: 'APPROVED', paymentState: 'CAPTURED'}`, the response redirects to `shop.checkout.onepage.success`. There is exactly one order for the cart, with status `processing`, an invoice, and an `order_transactions` row with `transaction_id` `'100101'` and `payment_method` `'afterpay'`. `$cart->fresh()->is_active` is false.
  - `it('should place only one order and capture once when the customer returns twice')`: call confirm twice. There is one order, and `Http::assertSentCount(1)`, or capture is mocked once. The second call redirects to the success page.
  - `it('should not capture when the cart total changed after the checkout started')`: seed `base_grand_total` +5. No capture request, no order, `is_active` true, error `cart-changed`.
  - `it('should not capture for an unknown token')`: error `invalid-token`, and `Http::assertNothingSent()`.
  - `it('should treat a confirm without success status as a cancel')`: `status=CANCELLED` at the confirm URL gives no capture and error `cancelled` (Review Focus 1).
  - `it('should place the order for a buy now cart')`: the cart has `is_active` 0 and `is_buy_now` 1 (Review Focus 5).
  - `it('should bring the customer back to the cart when they cancel at afterpay')`
- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Implement.** Follow `StripeController::success()` and `placeOrder()`. Look up the token. Unless `status === 'SUCCESS'`, treat it as a cancel. Inside `Cache::lock("afterpay.order.{$cartId}", 30)->block(10, ...)`, return any existing order. Otherwise reload the cart, recollect its totals and compare the total. Then capture, log `afterpay.captured` with the order id, token and cart id (the accepted-risk record), and create the order, invoice and transaction. Forget the cache entry once the order exists.
- [ ] **Step 4: Run them again.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: capture afterpay payments and place the order on return`.

### Task 6: Confirm failure paths

**Files:**
- Modify: `AfterpayController.php`, `lang/en/app.php`
- Test: append to `AfterpayConfirmTest.php` under a `// ====` "Failures" banner

**Interfaces:**
- Consumes: `AfterpayClient::capture()`, `refund()`, and the exceptions from Task 2.
- Produces: lang keys `declined`, `unconfirmed`, `refunded`.

- [ ] **Step 1: Write failing tests:**
  - `it('should tell the customer when afterpay declines the payment')`: capture returns `status: 'DECLINED'`. No order, error `declined`, and the cache entry is forgotten.
  - `it('should retry an unanswered capture once and keep the checkout open')`: capture returns 503 twice. Exactly 2 capture requests, no order, error `unconfirmed`, and the cache entry is still present.
  - `it('should place the order when the retried capture succeeds')`: the first capture returns 503, the second is approved. One order.
  - `it('should refund the payment when the order cannot be saved after capture')`: capture approved, then `OrderRepository::create` mocked to throw. One request to `/v2/payments/100101/refund` with `amount.amount` equal to the cart total, no order, error `refunded`.
  - `it('should log for staff when the automatic refund also fails')`: the refund returns 503. Assert `Log::shouldReceive('critical')` once, with context containing `afterpay_order_id` `'100101'`.
- [ ] **Step 2: Run them.** Expected: FAIL.
- [ ] **Step 3: Implement.** Retry capture once on `AfterpayUnavailableException`. Wrap the order creation that follows an approved capture in try/catch, then refund with `requestId` = `(string) Str::uuid()` and `merchantReference` = the cart id. Don't forget the token on an unknown outcome.
- [ ] **Step 4: Run** `vendor/bin/pest packages/AquaVault/Afterpay/tests --compact`. Expected: all PASS.
- [ ] **Step 5: Commit** `feat: handle declined, unconfirmed and failed afterpay captures`.

### Task 7: Verification gates

- [ ] **Step 1:** `vendor/bin/pint --dirty --format agent`. Expected: clean.
- [ ] **Step 2:** `vendor/bin/pest packages/AquaVault --compact` and `vendor/bin/pest --testsuite="Payment Feature Test" --compact`, or whatever the existing Payment suite is named in `phpunit.xml`. Expected: all pass.
- [ ] **Step 3:** `php artisan optimize:clear`. In the browser: Admin → Configure → Sales → Payment Methods shows the Afterpay section. With it switched on and test credentials filled in, Afterpay shows at checkout.
- [ ] **Step 4:** Commit any Pint fixes, as `style: pint`.
- [ ] **Release blocker (merchant):** a sandbox pass with real AU sandbox credentials. Confirm that `/v2/configuration` returns the limits, that AU addresses are accepted, and that a full checkout leaves a processing order with an invoice.
