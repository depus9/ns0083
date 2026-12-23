<?php

use AquaVault\Afterpay\Exceptions\AfterpayRejectedException;
use AquaVault\Afterpay\Exceptions\AfterpayUnavailableException;
use AquaVault\Afterpay\Services\AfterpayClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->setConfig([
        'sales.payment_methods.afterpay.merchant_id' => 'M1',
        'sales.payment_methods.afterpay.secret_key' => 'S1',
        'sales.payment_methods.afterpay.sandbox' => '1',
    ]);

    Cache::flush();
});

// ============================================================================
// Create Checkout
// ============================================================================

it('should create a checkout on the sandbox host with basic auth', function () {
    Http::fake([
        '*' => Http::response([
            'token' => 'tok_1',
            'expires' => '2026-12-22T10:00:00Z',
            'redirectCheckoutUrl' => 'https://portal.sandbox.afterpay.com/au/checkout/?token=tok_1',
        ]),
    ]);

    $cart = $this->createCartWithItems('afterpay');

    $checkout = app(AfterpayClient::class)->createCheckout($cart);

    expect($checkout['token'])->toBe('tok_1');

    Http::assertSent(function (Request $request) use ($cart) {
        return $request->url() === 'https://global-api-sandbox.afterpay.com/v2/checkouts'
            && $request->header('Authorization')[0] === 'Basic '.base64_encode('M1:S1')
            && $request['amount']['currency'] === 'AUD'
            && $request['merchant']['redirectConfirmUrl'] === route('afterpay.confirm')
            && $request['merchant']['redirectCancelUrl'] === route('afterpay.cancel')
            && $request['merchantReference'] === (string) $cart->id;
    });
});

it('should use the production host when sandbox is off', function () {
    $this->setConfig('sales.payment_methods.afterpay.sandbox', '0');

    Http::fake(['*' => Http::response(['token' => 'tok_1'])]);

    app(AfterpayClient::class)->createCheckout($this->createCartWithItems('afterpay'));

    Http::assertSent(fn (Request $request) => $request->url() === 'https://global-api.afterpay.com/v2/checkouts');
});

it('should send a user agent naming the merchant', function () {
    Http::fake(['*' => Http::response(['token' => 'tok_1'])]);

    app(AfterpayClient::class)->createCheckout($this->createCartWithItems('afterpay'));

    Http::assertSent(function (Request $request) {
        $userAgent = $request->header('User-Agent')[0];

        return $userAgent === 'AquaVaultAfterpay/1.0.0 (Bagisto/'.core()->version().'; PHP/'.PHP_VERSION.'; M1) '.config('app.url');
    });
});

it('should omit shipping when the cart has no shipping address', function () {
    Http::fake(['*' => Http::response(['token' => 'tok_1'])]);

    $cart = $this->createCartWithItems('afterpay');

    $cart->shipping_address()->delete();

    app(AfterpayClient::class)->createCheckout($cart->fresh());

    Http::assertSent(fn (Request $request) => ! array_key_exists('shipping', $request->data()) && isset($request['billing']));
});

// ============================================================================
// Error Handling
// ============================================================================

it('should treat a server error as afterpay being unavailable', function () {
    Http::fake(['*' => Http::response([], 503)]);

    app(AfterpayClient::class)->createCheckout($this->createCartWithItems('afterpay'));
})->throws(AfterpayUnavailableException::class);

it('should carry the afterpay error code on a rejection', function () {
    Http::fake(['*' => Http::response(['errorCode' => 'unsupported_payment_type', 'message' => 'Nope'], 422)]);

    try {
        app(AfterpayClient::class)->capture('tok_1');
    } catch (AfterpayRejectedException $exception) {
        expect($exception->errorCode)->toBe('unsupported_payment_type');

        return;
    }

    $this->fail('Expected a rejection.');
});

// ============================================================================
// Limits
// ============================================================================

it('should read and cache the order limits', function () {
    Http::fake([
        '*' => Http::response([
            'minimumAmount' => ['amount' => '1.00', 'currency' => 'AUD'],
            'maximumAmount' => ['amount' => '2000.00', 'currency' => 'AUD'],
        ]),
    ]);

    $client = app(AfterpayClient::class);

    expect($client->limits())->toBe(['minimum' => 1.0, 'maximum' => 2000.0])
        ->and($client->limits())->toBe(['minimum' => 1.0, 'maximum' => 2000.0]);

    Http::assertSentCount(1);
});

it('should return no limits when the configuration call fails', function () {
    Http::fake(['*' => Http::response([], 500)]);

    expect(app(AfterpayClient::class)->limits())->toBeNull();
});

it('should not ask afterpay again for ten minutes after the limits call fails', function () {
    Http::fake(['*' => Http::response([], 500)]);

    $client = app(AfterpayClient::class);

    expect($client->limits())->toBeNull()
        ->and($client->limits())->toBeNull();

    Http::assertSentCount(1);
});

it('should treat a limits response without a maximum as unknown and remember it', function () {
    Http::fake(['*' => Http::response(['minimumAmount' => ['amount' => '1.00', 'currency' => 'AUD']])]);

    $client = app(AfterpayClient::class);

    expect($client->limits())->toBeNull()
        ->and($client->limits())->toBeNull();

    Http::assertSentCount(1);
});

it('should give up on the limits call after five seconds', function () {
    Http::fake(['*' => Http::response([
        'maximumAmount' => ['amount' => '2000.00', 'currency' => 'AUD'],
    ])]);

    app(AfterpayClient::class)->limits();

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v2/configuration'));

    expect((fn () => $this->limitsRequest())->call(app(AfterpayClient::class))->getOptions())
        ->toMatchArray(['connect_timeout' => 3, 'timeout' => 5]);
});
