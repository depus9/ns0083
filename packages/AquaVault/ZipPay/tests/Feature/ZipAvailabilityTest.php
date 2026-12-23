<?php

use AquaVault\ZipPay\Payment\Zip;
use Illuminate\Support\Facades\Http;
use Webkul\Checkout\Facades\Cart;

beforeEach(function () {
    $this->setConfig([
        'sales.payment_methods.zip.active' => '1',
        'sales.payment_methods.zip.api_key' => 'K1',
        'sales.payment_methods.zip.sandbox' => '1',
    ]);

    Http::fake();
});

/**
 * Build a cart, make it current and report whether Zip is offered.
 */
function zipOffered($test, string $currency = 'AUD', string $baseCurrency = 'AUD'): bool
{
    $cart = $test->createCartWithItems('zip');

    $cart->update([
        'cart_currency_code' => $currency,
        'base_currency_code' => $baseCurrency,
    ]);

    Cart::setCart($cart);

    return app(Zip::class)->isAvailable();
}

// ============================================================================
// Availability
// ============================================================================

it('should offer zip for an AUD cart without limits, without calling zip', function () {
    expect(zipOffered($this))->toBeTrue();

    Http::assertNothingSent();
});

it('should hide zip when it is switched off', function () {
    $this->setConfig('sales.payment_methods.zip.active', '0');

    expect(zipOffered($this))->toBeFalse();
});

it('should hide zip without an api key', function () {
    $this->setConfig('sales.payment_methods.zip.api_key', '');

    expect(zipOffered($this))->toBeFalse();
});

it('should hide zip for a cart not in AUD', function () {
    expect(zipOffered($this, 'USD'))->toBeFalse();
});

it('should hide zip when the store base currency is not AUD', function () {
    expect(zipOffered($this, 'AUD', 'USD'))->toBeFalse();
});

it('should offer zip when the cart total is within the limits', function () {
    $this->setConfig([
        'sales.payment_methods.zip.minimum_order' => '0.01',
        'sales.payment_methods.zip.maximum_order' => '1000000',
    ]);

    expect(zipOffered($this))->toBeTrue();
});

it('should hide zip when the cart total is below the minimum', function () {
    $this->setConfig('sales.payment_methods.zip.minimum_order', '999999');

    expect(zipOffered($this))->toBeFalse();
});

it('should hide zip when the cart total is above the maximum', function () {
    $this->setConfig('sales.payment_methods.zip.maximum_order', '0.50');

    expect(zipOffered($this))->toBeFalse();
});
