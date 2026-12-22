<?php

use AquaVault\Afterpay\Payment\Afterpay;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Webkul\Checkout\Facades\Cart;

beforeEach(function () {
    $this->setConfig([
        'sales.payment_methods.afterpay.active' => '1',
        'sales.payment_methods.afterpay.merchant_id' => 'M1',
        'sales.payment_methods.afterpay.secret_key' => 'S1',
        'sales.payment_methods.afterpay.sandbox' => '1',
    ]);

    Cache::flush();
});

/**
 * Build a cart, make it current and report whether Afterpay is offered.
 */
function afterpayOffered($test, string $currency = 'AUD', string $baseCurrency = 'AUD'): bool
{
    $cart = $test->createCartWithItems('afterpay');

    $cart->update([
        'cart_currency_code' => $currency,
        'base_currency_code' => $baseCurrency,
    ]);

    Cart::setCart($cart);

    return app(Afterpay::class)->isAvailable();
}

/**
 * Build a configuration response body carrying the given limits.
 *
 * @return array<string, array<string, string>>
 */
function afterpayLimits(?string $minimum, string $maximum): array
{
    $body = ['maximumAmount' => ['amount' => $maximum, 'currency' => 'AUD']];

    if ($minimum !== null) {
        $body['minimumAmount'] = ['amount' => $minimum, 'currency' => 'AUD'];
    }

    return $body;
}

// ============================================================================
// Availability
// ============================================================================

it('should hide afterpay when it is switched off', function () {
    Http::fake(['*' => Http::response(afterpayLimits('1.00', '2000.00'))]);
    $this->setConfig('sales.payment_methods.afterpay.active', '0');

    expect(afterpayOffered($this))->toBeFalse();
});

it('should hide afterpay without a merchant id and secret key', function () {
    Http::fake(['*' => Http::response(afterpayLimits('1.00', '2000.00'))]);
    $this->setConfig([
        'sales.payment_methods.afterpay.merchant_id' => '',
        'sales.payment_methods.afterpay.secret_key' => '',
    ]);

    expect(afterpayOffered($this))->toBeFalse();
});

it('should offer afterpay when the cart total is within the limits', function () {
    Http::fake(['*' => Http::response(afterpayLimits('1.00', '2000.00'))]);
    expect(afterpayOffered($this))->toBeTrue();
});

it('should hide afterpay when the cart total is above the maximum', function () {
    Http::fake(['*' => Http::response(afterpayLimits(null, '0.50'))]);

    expect(afterpayOffered($this))->toBeFalse();
});

it('should hide afterpay when the cart total is below the minimum', function () {
    Http::fake(['*' => Http::response(afterpayLimits('999999.00', '1000000.00'))]);

    expect(afterpayOffered($this))->toBeFalse();
});

it('should offer afterpay when the limits cannot be read', function () {
    Http::fake(['*' => Http::response([], 500)]);

    expect(afterpayOffered($this))->toBeTrue();
});

it('should hide afterpay for a cart not in AUD', function () {
    Http::fake(['*' => Http::response(afterpayLimits('1.00', '2000.00'))]);
    expect(afterpayOffered($this, 'USD'))->toBeFalse();
});

it('should hide afterpay when the store base currency is not AUD', function () {
    Http::fake(['*' => Http::response(afterpayLimits('1.00', '2000.00'))]);
    expect(afterpayOffered($this, 'AUD', 'USD'))->toBeFalse();
});
