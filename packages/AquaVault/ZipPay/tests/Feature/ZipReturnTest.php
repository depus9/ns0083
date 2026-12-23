<?php

use AquaVault\ZipPay\Http\Controllers\ZipController;
use AquaVault\ZipPay\Payment\Zip;
use AquaVault\ZipPay\Services\ZipClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\Customer\Models\Customer;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\OrderTransactionRepository;

beforeEach(function () {
    $this->setConfig([
        'sales.payment_methods.zip.active' => '1',
        'sales.payment_methods.zip.api_key' => 'K1',
        'sales.payment_methods.zip.sandbox' => '1',
    ]);

    Cache::flush();

    Sleep::fake();
});

/**
 * Build a captured charge response body.
 *
 * @return array<string, mixed>
 */
function zipCapturedCharge(): array
{
    return ['id' => 'ch_1', 'state' => 'captured', 'amount' => 25.5, 'receipt_number' => 1001];
}

/**
 * Seed the pending checkout the redirect step would have cached.
 */
function seedZipCheckout($cart, float $offset = 0.0): void
{
    Cache::put('zip.checkout.co_1', [
        'cart_id' => $cart->id,
        'base_grand_total' => (string) ((float) $cart->fresh()->base_grand_total + $offset),
    ], 10800);
}

/**
 * Open the return route as the owner of the given cart.
 */
function visitZipReturn($test, $cart, string $query = 'result=Approved&checkoutId=co_1')
{
    Cart::setCart($cart->fresh());

    return $test->actingAs(Customer::query()->find($cart->customer_id), 'customer')
        ->get(route('zip.return').'?'.$query);
}

/**
 * Make the order repository fail to save an order.
 */
function failZipOrderSave(): void
{
    $repository = Mockery::mock(OrderRepository::class);

    $repository->shouldReceive('findOneWhere')->andReturn(null);
    $repository->shouldReceive('create')->andThrow(new RuntimeException('database down'));

    app()->instance(OrderRepository::class, $repository);
}

// ============================================================================
// Approved
// ============================================================================

it('should place a processing, invoiced order when zip approves the payment', function () {
    Http::fake(['*' => Http::response(zipCapturedCharge())]);

    $cart = $this->createCartWithItems('zip');

    seedZipCheckout($cart);

    visitZipReturn($this, $cart)->assertRedirect(route('shop.checkout.onepage.success'));

    $orders = Order::query()->where('cart_id', $cart->id)->get();

    expect($orders)->toHaveCount(1)
        ->and($orders->first()->status)->toBe('processing')
        ->and($orders->first()->invoices)->toHaveCount(1)
        ->and($orders->first()->payment->method)->toBe('zip')
        ->and($orders->first()->payment->additional)->toMatchArray([
            'zip_charge_id' => 'ch_1',
            'zip_checkout_id' => 'co_1',
            'zip_receipt_number' => 1001,
            'zip_state' => 'captured',
        ])
        ->and($cart->fresh()->is_active)->toBeFalsy();

    $this->assertDatabaseHas('order_transactions', [
        'transaction_id' => 'ch_1',
        'payment_method' => 'zip',
        'order_id' => $orders->first()->id,
        'status' => 'captured',
    ]);

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/charges')
        && (float) $request['amount'] === round((float) $cart->fresh()->base_grand_total, 2)
        && $request['reference'] === (string) $cart->id);
});

it('should accept the result whatever its case', function () {
    Http::fake(['*' => Http::response(zipCapturedCharge())]);

    $cart = $this->createCartWithItems('zip');

    seedZipCheckout($cart);

    visitZipReturn($this, $cart, 'result=approved&checkoutId=co_1')->assertRedirect(route('shop.checkout.onepage.success'));
});

it('should charge once and place one order when the customer returns twice', function () {
    Http::fake(['*' => Http::response(zipCapturedCharge())]);

    $cart = $this->createCartWithItems('zip');

    seedZipCheckout($cart);

    visitZipReturn($this, $cart)->assertRedirect(route('shop.checkout.onepage.success'));

    visitZipReturn($this, $cart)->assertRedirect(route('shop.checkout.onepage.success'));

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(1);

    Http::assertSentCount(1);
});

it('should place the order for a buy now cart', function () {
    Http::fake(['*' => Http::response(zipCapturedCharge())]);

    $cart = $this->createCartWithItems('zip', ['is_active' => 0, 'is_buy_now' => 1]);

    seedZipCheckout($cart);

    visitZipReturn($this, $cart)->assertRedirect(route('shop.checkout.onepage.success'));

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(1);
});

it('should place an order for a guest cart', function () {
    Http::fake(['*' => Http::response(zipCapturedCharge())]);

    $cart = $this->createCartWithItems('zip', ['is_guest' => true, 'customer_id' => null]);

    seedZipCheckout($cart);

    $this->get(route('zip.return', ['result' => 'Approved', 'checkoutId' => 'co_1']))
        ->assertRedirect(route('shop.checkout.onepage.success'));

    expect(Order::query()->where('cart_id', $cart->id)->firstOrFail()->is_guest)->toBeTruthy();
});

// ============================================================================
// Not Approved
// ============================================================================

it('should not charge when the cart total changed after the checkout started', function () {
    Http::fake();

    $cart = $this->createCartWithItems('zip');

    seedZipCheckout($cart, 5.0);

    visitZipReturn($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('zip::app.response.cart-changed'));

    Http::assertNothingSent();

    expect($cart->fresh()->is_active)->toBeTruthy();
});

it('should not charge for an unknown checkout', function () {
    Http::fake();

    $cart = $this->createCartWithItems('zip');

    visitZipReturn($this, $cart, 'result=Approved&checkoutId=co_unknown')
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('zip::app.response.invalid-checkout'));

    Http::assertNothingSent();
});

it('should send the customer back without charging when zip does not approve', function (string $query, string $key) {
    Http::fake();

    $cart = $this->createCartWithItems('zip');

    seedZipCheckout($cart);

    visitZipReturn($this, $cart, $query)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('zip::app.response.'.$key));

    Http::assertNothingSent();

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(0);
})->with([
    'declined' => ['result=Declined&checkoutId=co_1', 'declined'],
    'referred' => ['result=Referred&checkoutId=co_1', 'referred'],
    'cancelled' => ['result=Cancelled&checkoutId=co_1', 'cancelled'],
    'no result' => ['checkoutId=co_1', 'cancelled'],
]);

// ============================================================================
// Charge Failures
// ============================================================================

it('should keep the checkout and alert staff when zip never answers the charge', function () {
    Http::fake(['*' => Http::response([], 503)]);

    Log::spy();

    $cart = $this->createCartWithItems('zip');

    seedZipCheckout($cart);

    visitZipReturn($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('zip::app.response.unconfirmed'));

    Http::assertSentCount(4);

    Log::shouldHaveReceived('critical')->once()->withArgs(fn ($message, $context) => $message === 'zip.charge_unconfirmed'
        && $context['zip_checkout_id'] === 'co_1'
        && $context['cart_id'] === $cart->id);

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(0)
        ->and(Cache::has('zip.checkout.co_1'))->toBeTrue();
});

it('should treat a rejected charge as a failed payment and forget the checkout', function () {
    Http::fake(['*' => Http::response(['code' => 'account_insufficient_funds', 'message' => 'No funds'], 403)]);

    $cart = $this->createCartWithItems('zip');

    seedZipCheckout($cart);

    visitZipReturn($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('zip::app.response.payment-failed'));

    Http::assertSentCount(1);

    expect(Cache::has('zip.checkout.co_1'))->toBeFalse();
});

it('should warn staff about a charge state zip has not documented', function () {
    Log::spy();

    Http::fake(['*' => Http::response(['id' => 'ch_1', 'state' => 'pending'])]);

    $cart = $this->createCartWithItems('zip');

    seedZipCheckout($cart);

    visitZipReturn($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('zip::app.response.payment-failed'));

    Log::shouldHaveReceived('warning')->once()->withArgs(fn ($message, $context) => $message === 'zip.unexpected_charge_state'
        && $context['state'] === 'pending');

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(0);
});

it('should not place an order when zip approves without a charge id', function () {
    Http::fake(['*' => Http::response(['state' => 'captured'])]);

    Log::spy();

    $cart = $this->createCartWithItems('zip');

    seedZipCheckout($cart);

    visitZipReturn($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('zip::app.response.unconfirmed'));

    Log::shouldHaveReceived('critical')->once()->withArgs(fn ($message, $context) => $message === 'zip.charged_without_id');

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(0)
        ->and(Cache::has('zip.checkout.co_1'))->toBeTrue();
});

// ============================================================================
// Refunds
// ============================================================================

it('should refund the charge when the order cannot be saved', function () {
    Http::fake([
        '*/charges' => Http::response(zipCapturedCharge()),
        '*/refunds' => Http::response(['id' => 'rf_1']),
    ]);

    $cart = $this->createCartWithItems('zip');

    seedZipCheckout($cart);

    failZipOrderSave();

    visitZipReturn($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('zip::app.response.refunded'));

    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/refunds')
        && $request['charge_id'] === 'ch_1'
        && (float) $request['amount'] === 25.5
        && $request['reference'] === (string) $cart->id
        && $request->header('Idempotency-Key')[0] === ZipClient::idempotencyKey('refund', 'co_1'));

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(0)
        ->and(Cache::has('zip.checkout.co_1'))->toBeFalse();
});

it('should alert staff and block another charge when the automatic refund also fails', function () {
    Http::fake([
        '*/charges' => Http::response(zipCapturedCharge()),
        '*/refunds' => Http::response([], 503),
    ]);

    Log::spy();

    $cart = $this->createCartWithItems('zip');

    seedZipCheckout($cart);

    failZipOrderSave();

    visitZipReturn($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('zip::app.response.refund-pending'));

    Log::shouldHaveReceived('critical')->once()->withArgs(fn ($message, $context) => $message === 'zip.refund_failed_after_charge'
        && $context['zip_charge_id'] === 'ch_1');

    expect(Cache::get('zip.checkout.co_1')['refund_pending'])->toBeTrue();

    $sent = count(Http::recorded());

    visitZipReturn($this, $cart)
        ->assertSessionHas('error', trans('zip::app.response.refund-pending'));

    expect(Http::recorded())->toHaveCount($sent);
});

// ============================================================================
// Concurrency
// ============================================================================

it('should ask the customer to check back when the order lock stays busy', function () {
    Http::fake();

    app()->bind(ZipController::class, fn () => new class(app(CartRepository::class), app(OrderRepository::class), app(OrderTransactionRepository::class), app(InvoiceRepository::class), app(Zip::class), app(ZipClient::class)) extends ZipController
    {
        protected int $lockWaitSeconds = 1;
    });

    $cart = $this->createCartWithItems('zip');

    seedZipCheckout($cart);

    $lock = Cache::lock('zip.order.'.$cart->id, 120);

    $lock->get();

    visitZipReturn($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('zip::app.response.unconfirmed'));

    Http::assertNothingSent();

    $lock->release();
});

it('should not create a second order when one appeared while charging', function () {
    $cart = $this->createCartWithItems('zip');

    seedZipCheckout($cart);

    Http::fake(function () use ($cart) {
        Order::factory()->create(['cart_id' => $cart->id]);

        return Http::response(zipCapturedCharge());
    });

    visitZipReturn($this, $cart)->assertRedirect(route('shop.checkout.onepage.success'));

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(1);
});
