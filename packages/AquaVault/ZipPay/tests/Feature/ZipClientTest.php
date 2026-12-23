<?php

use AquaVault\ZipPay\Exceptions\ZipRejectedException;
use AquaVault\ZipPay\Exceptions\ZipUnavailableException;
use AquaVault\ZipPay\Services\ZipClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function () {
    $this->setConfig([
        'sales.payment_methods.zip.api_key' => 'K1',
        'sales.payment_methods.zip.sandbox' => '1',
    ]);

    Sleep::fake();
});

/**
 * Add up the item amounts of a checkout request.
 */
function zipItemsTotal(Request $request): float
{
    return round(collect($request['order']['items'])->sum(fn (array $item) => $item['amount'] * $item['quantity']), 2);
}

// ============================================================================
// Create Checkout
// ============================================================================

it('should create a checkout on the sandbox host with the api key and version', function () {
    Http::fake(['*' => Http::response(['id' => 'co_1', 'uri' => 'https://sandbox.zip.co/checkout/co_1'])]);

    $cart = $this->createCartWithItems('zip');

    $checkout = app(ZipClient::class)->createCheckout($cart);

    expect($checkout['id'])->toBe('co_1');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://sand.merchant-api.com/merchant/checkouts'
        && $request->header('Authorization')[0] === 'Bearer K1'
        && $request->header('Zip-Version')[0] === '2021-08-25'
        && str_starts_with($request['order']['reference'], $cart->id.'-')
        && $request['order']['currency'] === 'AUD'
        && $request['config']['redirect_uri'] === route('zip.return')
        && $request['metadata']['platform'] === 'Bagisto'
        && $request['shopper']['email'] === $cart->customer_email);
});

it('should use the production host when sandbox is off', function () {
    $this->setConfig('sales.payment_methods.zip.sandbox', '0');

    Http::fake(['*' => Http::response(['id' => 'co_1'])]);

    app(ZipClient::class)->createCheckout($this->createCartWithItems('zip'));

    Http::assertSent(fn (Request $request) => $request->url() === 'https://merchant-api.com/merchant/checkouts');
});

it('should give every checkout attempt for a cart its own reference', function () {
    Http::fake(['*' => Http::response(['id' => 'co_1'])]);

    $cart = $this->createCartWithItems('zip');

    app(ZipClient::class)->createCheckout($cart);

    app(ZipClient::class)->createCheckout($cart);

    $references = collect(Http::recorded())->map(fn ($pair) => $pair[0]['order']['reference'])->unique();

    expect($references)->toHaveCount(2);
});

it('should send item, shipping, discount and tax lines that add up to the order amount', function () {
    Http::fake(['*' => Http::response(['id' => 'co_1'])]);

    $cart = $this->createCartWithItems('zip');

    $cart->items->first()->update(['base_price' => 20, 'quantity' => 2, 'base_total' => 40]);

    $cart->update([
        'base_shipping_amount' => 10,
        'base_discount_amount' => 5,
        'base_grand_total' => 48.5,
    ]);

    app(ZipClient::class)->createCheckout($cart->fresh());

    Http::assertSent(fn (Request $request) => (float) $request['order']['amount'] === 48.5
        && collect($request['order']['items'])->map(fn (array $item) => [$item['type'], (float) $item['amount'], $item['quantity']])->all() === [
            ['sku', 20.0, 2],
            ['shipping', 10.0, 1],
            ['discount', -5.0, 1],
            ['tax', 3.5, 1],
        ]);
});

it('should put rounding that overshoots the order amount on a discount line, never a negative tax line', function () {
    Http::fake(['*' => Http::response(['id' => 'co_1'])]);

    $cart = $this->createCartWithItems('zip');

    $cart->items->first()->update(['base_price' => 1.6667, 'quantity' => 3, 'base_total' => 5]);

    $cart->update(['base_shipping_amount' => 0, 'base_discount_amount' => 0, 'base_grand_total' => 5]);

    app(ZipClient::class)->createCheckout($cart->fresh());

    Http::assertSent(fn (Request $request) => zipItemsTotal($request) === 5.0
        && collect($request['order']['items'])->where('type', 'tax')->isEmpty()
        && (float) collect($request['order']['items'])->firstWhere('type', 'discount')['amount'] === -0.01);
});

it('should send the billing phone as digits and ship to the shipping address', function () {
    Http::fake(['*' => Http::response(['id' => 'co_1'])]);

    $cart = $this->createCartWithItems('zip');

    $cart->billing_address->update(['phone' => '+61 (400) 123-456']);

    app(ZipClient::class)->createCheckout($cart->fresh());

    Http::assertSent(fn (Request $request) => $request['shopper']['phone'] === '61400123456'
        && $request['shopper']['billing_address']['postal_code'] === (string) $cart->billing_address->postcode
        && $request['order']['shipping']['pickup'] === false
        && $request['order']['shipping']['address']['city'] === (string) $cart->shipping_address->city);
});

it('should mark the order as pickup when the cart has no shipping address', function () {
    Http::fake(['*' => Http::response(['id' => 'co_1'])]);

    $cart = $this->createCartWithItems('zip');

    $cart->shipping_address()->delete();

    app(ZipClient::class)->createCheckout($cart->fresh());

    Http::assertSent(fn (Request $request) => $request['order']['shipping'] === ['pickup' => true]);
});

it('should throw a rejection with zip error code for a 4xx', function () {
    Http::fake(['*' => Http::response(['error' => ['code' => 'validation_error', 'message' => 'Bad']], 400)]);

    try {
        app(ZipClient::class)->createCheckout($this->createCartWithItems('zip'));

        $this->fail('Expected a rejection.');
    } catch (ZipRejectedException $exception) {
        expect($exception->errorCode)->toBe('validation_error')
            ->and($exception->getMessage())->toBe('Bad');
    }
});

it('should read the error code from a top level error body', function () {
    Http::fake(['*' => Http::response(['code' => 'validation_error', 'message' => 'Bad', 'items' => null], 400)]);

    try {
        app(ZipClient::class)->createCheckout($this->createCartWithItems('zip'));

        $this->fail('Expected a rejection.');
    } catch (ZipRejectedException $exception) {
        expect($exception->errorCode)->toBe('validation_error');
    }
});

// ============================================================================
// Charge
// ============================================================================

it('should capture a charge against the checkout with a stable idempotency key', function () {
    Http::fake(['*' => Http::response(['id' => 'ch_1', 'state' => 'captured'])]);

    $charge = app(ZipClient::class)->charge('co_1', '10.005', '42');

    expect($charge['id'])->toBe('ch_1');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://sand.merchant-api.com/merchant/charges'
        && $request['authority'] === ['type' => 'checkout_id', 'value' => 'co_1']
        && (float) $request['amount'] === 10.01
        && $request['currency'] === 'AUD'
        && $request['capture'] === true
        && $request['reference'] === '42'
        && $request->header('Idempotency-Key')[0] === ZipClient::idempotencyKey('charge', 'co_1'));
});

it('should derive a uuid shaped idempotency key that differs by purpose', function () {
    expect(ZipClient::idempotencyKey('charge', 'co_1'))->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/')
        ->and(ZipClient::idempotencyKey('charge', 'co_1'))->toBe(ZipClient::idempotencyKey('charge', 'co_1'))
        ->and(ZipClient::idempotencyKey('refund', 'co_1'))->not->toBe(ZipClient::idempotencyKey('charge', 'co_1'));
});

it('should retry an unanswered charge with the same key on zip schedule', function () {
    Http::fakeSequence()
        ->push([], 503)
        ->push([], 409)
        ->push([], 500)
        ->push(['id' => 'ch_1', 'state' => 'captured']);

    $charge = app(ZipClient::class)->charge('co_1', 10, '42');

    expect($charge['id'])->toBe('ch_1');

    $keys = collect(Http::recorded())->map(fn ($pair) => $pair[0]->header('Idempotency-Key')[0])->unique();

    expect($keys->all())->toBe([ZipClient::idempotencyKey('charge', 'co_1')]);

    Sleep::assertSequence([Sleep::for(10)->seconds(), Sleep::for(5)->seconds(), Sleep::for(5)->seconds()]);
});

it('should give up after four unanswered charge attempts', function () {
    Http::fake(['*' => Http::response([], 503)]);

    expect(fn () => app(ZipClient::class)->charge('co_1', 10, '42'))->toThrow(ZipUnavailableException::class);

    Http::assertSentCount(4);
});

it('should retry a charge whose connection fails', function () {
    Http::fakeSequence()
        ->pushFailedConnection()
        ->push(['id' => 'ch_1', 'state' => 'captured']);

    expect(app(ZipClient::class)->charge('co_1', 10, '42')['id'])->toBe('ch_1');

    Http::assertSentCount(2);
});

it('should not retry a rejected charge', function () {
    Http::fake(['*' => Http::response(['error' => ['code' => 'account_insufficient_funds', 'message' => 'No funds']], 403)]);

    expect(fn () => app(ZipClient::class)->charge('co_1', 10, '42'))->toThrow(ZipRejectedException::class);

    Http::assertSentCount(1);
});

// ============================================================================
// Refund
// ============================================================================

it('should refund a charge with the given idempotency key', function () {
    Http::fake(['*' => Http::response(['id' => 'rf_1'])]);

    app(ZipClient::class)->refund('ch_1', '25.50', '42', 'key-1');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://sand.merchant-api.com/merchant/refunds'
        && $request['charge_id'] === 'ch_1'
        && (float) $request['amount'] === 25.5
        && $request['reference'] === '42'
        && $request['reason'] !== ''
        && $request->header('Idempotency-Key')[0] === 'key-1');
});
