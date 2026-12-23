<?php

use AquaVault\Afterpay\Http\Controllers\AfterpayController;
use AquaVault\Afterpay\Payment\Afterpay;
use AquaVault\Afterpay\Services\AfterpayClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\Customer\Models\Customer;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\OrderTransactionRepository;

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
 * Fake an approved capture response.
 */
function fakeAfterpayCapture(): void
{
    Http::fake([
        '*' => Http::response(['id' => '100101', 'status' => 'APPROVED', 'paymentState' => 'CAPTURED']),
    ]);
}

/**
 * Seed the pending checkout the redirect step would have cached.
 */
function seedAfterpayCheckout($cart, float $offset = 0.0): void
{
    Cache::put('afterpay.checkout.tok_1', [
        'cart_id' => $cart->id,
        'base_grand_total' => (string) ((float) $cart->fresh()->base_grand_total + $offset),
    ], 10800);
}

/**
 * Open the confirm route as the owner of the given cart.
 */
function visitAfterpayConfirm($test, $cart, string $query = 'orderToken=tok_1&status=SUCCESS')
{
    Cart::setCart($cart->fresh());

    return $test->actingAs(Customer::query()->find($cart->customer_id), 'customer')
        ->get(route('afterpay.confirm').'?'.$query);
}

// ============================================================================
// Confirm
// ============================================================================

it('should place a processing, invoiced order when afterpay approves the payment', function () {
    fakeAfterpayCapture();

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    visitAfterpayConfirm($this, $cart)->assertRedirect(route('shop.checkout.onepage.success'));

    $orders = Order::query()->where('cart_id', $cart->id)->get();

    expect($orders)->toHaveCount(1)
        ->and($orders->first()->status)->toBe('processing')
        ->and($orders->first()->invoices)->toHaveCount(1)
        ->and($orders->first()->payment->additional)->toMatchArray([
            'afterpay_order_id' => '100101',
            'afterpay_token' => 'tok_1',
            'afterpay_status' => 'CAPTURED',
        ])
        ->and($cart->fresh()->is_active)->toBeFalsy();

    $this->assertDatabaseHas('order_transactions', [
        'transaction_id' => '100101',
        'payment_method' => 'afterpay',
        'order_id' => $orders->first()->id,
        'status' => 'CAPTURED',
    ]);
});

it('should record afterpay on the order even if the cart payment method changed meanwhile', function () {
    fakeAfterpayCapture();

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    $cart->payment->update(['method' => 'cashondelivery', 'method_title' => 'Cash On Delivery']);

    visitAfterpayConfirm($this, $cart)->assertRedirect(route('shop.checkout.onepage.success'));

    $order = Order::query()->where('cart_id', $cart->id)->firstOrFail();

    expect($order->payment->method)->toBe('afterpay')
        ->and($order->payment->method_title)->toBe('Afterpay');
});

it('should place only one order and capture once when the customer returns twice', function () {
    fakeAfterpayCapture();

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    visitAfterpayConfirm($this, $cart)->assertRedirect(route('shop.checkout.onepage.success'));

    visitAfterpayConfirm($this, $cart)->assertRedirect(route('shop.checkout.onepage.success'));

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(1);

    Http::assertSentCount(1);
});

it('should not capture when the cart total changed after the checkout started', function () {
    Http::fake();

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart, 5.0);

    visitAfterpayConfirm($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.cart-changed'));

    Http::assertNothingSent();

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(0)
        ->and($cart->fresh()->is_active)->toBeTruthy();
});

it('should not capture for an unknown token', function () {
    Http::fake();

    $cart = $this->createCartWithItems('afterpay');

    visitAfterpayConfirm($this, $cart, 'orderToken=unknown&status=SUCCESS')
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.invalid-token'));

    Http::assertNothingSent();
});

it('should treat a confirm without success status as a cancel', function () {
    Http::fake();

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    visitAfterpayConfirm($this, $cart, 'orderToken=tok_1&status=CANCELLED')
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.cancelled'));

    Http::assertNothingSent();

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(0);
});

it('should place the order for a buy now cart', function () {
    fakeAfterpayCapture();

    $cart = $this->createCartWithItems('afterpay', ['is_active' => 0, 'is_buy_now' => 1]);

    seedAfterpayCheckout($cart);

    visitAfterpayConfirm($this, $cart)->assertRedirect(route('shop.checkout.onepage.success'));

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(1);
});

// ============================================================================
// Cancel
// ============================================================================

it('should bring the customer back to the cart when they cancel at afterpay', function () {
    Http::fake();

    $cart = $this->createCartWithItems('afterpay');

    $this->actingAs(Customer::query()->find($cart->customer_id), 'customer')
        ->get(route('afterpay.cancel'))
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.cancelled'));

    Http::assertNothingSent();
});

// ============================================================================
// Concurrency
// ============================================================================

it('should not create a second order when one appeared while capturing', function () {
    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    Http::fake(function () use ($cart) {
        Order::factory()->create(['cart_id' => $cart->id]);

        return Http::response(['id' => '100101', 'status' => 'APPROVED', 'paymentState' => 'CAPTURED']);
    });

    visitAfterpayConfirm($this, $cart)->assertRedirect(route('shop.checkout.onepage.success'));

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(1);
});

it('should ask the customer to refresh when the order lock stays busy', function () {
    Http::fake();

    app()->bind(AfterpayController::class, fn () => new class(app(CartRepository::class), app(OrderRepository::class), app(OrderTransactionRepository::class), app(InvoiceRepository::class), app(Afterpay::class), app(AfterpayClient::class)) extends AfterpayController
    {
        protected int $lockWaitSeconds = 1;
    });

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    $lock = Cache::lock('afterpay.order.'.$cart->id, 120);

    $lock->get();

    visitAfterpayConfirm($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.unconfirmed'));

    Http::assertNothingSent();

    $lock->release();
});

// ============================================================================
// Failures
// ============================================================================

it('should tell the customer when afterpay declines the payment', function () {
    Http::fake(['*' => Http::response(['id' => '100101', 'status' => 'DECLINED'])]);

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    visitAfterpayConfirm($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.declined'));

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(0)
        ->and(Cache::has('afterpay.checkout.tok_1'))->toBeFalse();
});

it('should retry an unanswered capture once and keep the checkout open', function () {
    Http::fake(['*' => Http::response([], 503)]);

    Log::spy();

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    visitAfterpayConfirm($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.unconfirmed'));

    Http::assertSentCount(2);

    Log::shouldHaveReceived('critical')->once()->withArgs(fn ($message, $context) => $context['afterpay_token'] === 'tok_1' && $context['cart_id'] === $cart->id);

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(0)
        ->and(Cache::has('afterpay.checkout.tok_1'))->toBeTrue();
});

it('should place the order when the retried capture succeeds', function () {
    Http::fakeSequence()
        ->push([], 503)
        ->push(['id' => '100101', 'status' => 'APPROVED', 'paymentState' => 'CAPTURED']);

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    visitAfterpayConfirm($this, $cart)->assertRedirect(route('shop.checkout.onepage.success'));

    Http::assertSentCount(2);

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(1);
});

it('should treat a rejected capture as a failed payment and forget the checkout', function () {
    Http::fake(['*' => Http::response(['errorCode' => 'invalid_token', 'message' => 'Invalid token'], 402)]);

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    visitAfterpayConfirm($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.payment-failed'));

    Http::assertSentCount(1);

    expect(Cache::has('afterpay.checkout.tok_1'))->toBeFalse();
});

it('should not place an order when afterpay approves without a payment id', function () {
    Http::fake(['*' => Http::response(['status' => 'APPROVED'])]);

    Log::spy();

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    visitAfterpayConfirm($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.unconfirmed'));

    Log::shouldHaveReceived('critical')->once()->withArgs(fn ($message, $context) => $context['afterpay_token'] === 'tok_1' && $context['cart_id'] === $cart->id);

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(0)
        ->and(Cache::has('afterpay.checkout.tok_1'))->toBeTrue();
});

it('should refund the payment when the order cannot be saved after capture', function () {
    Http::fake([
        '*/v2/payments/capture' => Http::response(['id' => '100101', 'status' => 'APPROVED', 'paymentState' => 'CAPTURED']),
        '*/v2/payments/100101/refund' => Http::response(['refundId' => 'r1']),
    ]);

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    $total = number_format((float) $cart->fresh()->base_grand_total, 2, '.', '');

    $this->mock(OrderRepository::class, function ($mock) {
        $mock->shouldReceive('findOneWhere')->andReturn(null);
        $mock->shouldReceive('create')->andThrow(new RuntimeException('database down'));
    });

    visitAfterpayConfirm($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.refunded'));

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v2/payments/100101/refund')
        && $request['amount']['amount'] === $total
        && $request['merchantReference'] === (string) $cart->id
        && $request['requestId'] === substr(hash('sha256', 'tok_1'), 0, 32));

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(0)
        ->and(Cache::has('afterpay.checkout.tok_1'))->toBeFalse();
});

it('should log for staff when the automatic refund also fails', function () {
    Http::fake([
        '*/v2/payments/capture' => Http::response(['id' => '100101', 'status' => 'APPROVED', 'paymentState' => 'CAPTURED']),
        '*/v2/payments/100101/refund' => Http::response([], 503),
    ]);

    Log::spy();

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    $this->mock(OrderRepository::class, function ($mock) {
        $mock->shouldReceive('findOneWhere')->andReturn(null);
        $mock->shouldReceive('create')->andThrow(new RuntimeException('database down'));
    });

    visitAfterpayConfirm($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.refund-pending'));

    Log::shouldHaveReceived('critical')->once()->withArgs(fn ($message, $context) => $context['afterpay_order_id'] === '100101');

    expect(Cache::get('afterpay.checkout.tok_1')['refund_pending'])->toBeTrue();
});

it('should not capture again after a refund is pending', function () {
    Http::fake();

    $cart = $this->createCartWithItems('afterpay');

    Cache::put('afterpay.checkout.tok_1', [
        'cart_id' => $cart->id,
        'base_grand_total' => (string) $cart->fresh()->base_grand_total,
        'refund_pending' => true,
    ], 10800);

    visitAfterpayConfirm($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.refund-pending'));

    Http::assertNothingSent();

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(0);
});

it('should refund the payment when the order lookup fails after capture', function () {
    Http::fake([
        '*/v2/payments/capture' => Http::response(['id' => '100101', 'status' => 'APPROVED', 'paymentState' => 'CAPTURED']),
        '*/v2/payments/100101/refund' => Http::response(['refundId' => 'r1']),
    ]);

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    $calls = 0;

    $this->mock(OrderRepository::class, function ($mock) use (&$calls) {
        $mock->shouldNotReceive('create');
        $mock->shouldReceive('findOneWhere')->andReturnUsing(function () use (&$calls) {
            if (++$calls > 1) {
                throw new RuntimeException('database gone');
            }

            return null;
        });
    });

    visitAfterpayConfirm($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.refunded'));

    Http::assertSentCount(2);

    expect(Http::recorded(fn ($request) => str_ends_with($request->url(), '/refund')))->toHaveCount(1);

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(0);
});

it('should warn staff about a capture status afterpay has not documented', function () {
    Log::spy();

    Http::fake(['*' => Http::response(['id' => '100101', 'status' => 'PENDING'])]);

    $cart = $this->createCartWithItems('afterpay');

    seedAfterpayCheckout($cart);

    visitAfterpayConfirm($this, $cart)
        ->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error', trans('afterpay::app.response.payment-failed'));

    Log::shouldHaveReceived('warning')->once()->withArgs(fn ($message, $context) => $message === 'afterpay.unexpected_capture_status'
        && $context['status'] === 'PENDING'
        && $context['afterpay_token'] === 'tok_1'
        && $context['cart_id'] === $cart->id);

    expect(Order::query()->where('cart_id', $cart->id)->count())->toBe(0);
});

it('should place an order for a guest cart', function () {
    fakeAfterpayCapture();

    $cart = $this->createCartWithItems('afterpay', ['is_guest' => true, 'customer_id' => null]);

    seedAfterpayCheckout($cart);

    $this->get(route('afterpay.confirm', ['orderToken' => 'tok_1', 'status' => 'SUCCESS']))
        ->assertRedirect(route('shop.checkout.onepage.success'));

    $order = Order::query()->where('cart_id', $cart->id)->firstOrFail();

    expect($order->status)->toBe('processing')
        ->and($order->is_guest)->toBeTruthy()
        ->and($order->invoices)->toHaveCount(1);
});
