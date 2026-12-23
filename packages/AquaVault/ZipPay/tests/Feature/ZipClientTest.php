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
        && $request['order']['reference'] === (string) $cart->id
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

it('should send items that add up to the order amount, with shipping, tax and a negative discount', function () {
    Http::fake(['*' => Http::response(['id' => 'co_1'])]);

    $cart = $this->createCartWithItems('zip');

    $subTotal = (float) $cart->items->sum('base_total');

    $cart->update([
        'base_shipping_amount' => 10,
        'base_tax_total' => 1.005,
        'base_discount_amount' => 5,
        'base_grand_total' => $subTotal + 10 + 1.005 - 5,
    ]);

    app(ZipClient::class)->createCheckout($cart->fresh());

    Http::assertSent(function (Request $request) {
        $types = collect($request['order']['items'])->pluck('amount', 'type');

        return zipItemsTotal($request) === (float) $request['order']['amount']
            && (float) $types['shipping'] === 10.0
            && (float) $types['discount'] === -5.0
            && $types->has('tax');
    });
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
