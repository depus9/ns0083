<?php

use AquaVault\Theme\Database\Seeders\SectionTableSeeder;
use AquaVault\Theme\Support\AccountOverview;
use Spatie\ResponseCache\Facades\ResponseCache;
use Webkul\Core\Core as BaseCore;
use Webkul\Core\Facades\Core;
use Webkul\Customer\Models\CustomerAddress;
use Webkul\Sales\Models\Order;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    ResponseCache::clear();

    core()->getDefaultChannel()->update(['theme' => SectionTableSeeder::THEME_CODE]);

    Core::clearResolvedInstance(BaseCore::class);
});

// ============================================================================
// Overview
// ============================================================================

it('should list only the latest orders of the signed-in customer on the overview', function () {
    $customer = $this->loginAsCustomer();

    $orders = collect(range(1, 4))->map(fn () => $this->createOrder(customer: $customer));

    $otherOrder = $this->createOrder();

    $orderNumber = fn (Order $order) => trans('aquavault::app.account.order-number', ['number' => $order->increment_id]);

    $response = $this->get(route('shop.customers.account.index'))
        ->assertOk()
        ->assertSee(trans('aquavault::app.account.recent-orders'))
        ->assertSeeInOrder([$orderNumber($orders[3]), $orderNumber($orders[2]), $orderNumber($orders[1])])
        ->assertDontSee($orderNumber($orders[0]))
        ->assertDontSee(route('shop.customers.account.orders.view', $otherOrder->id), false);

    expect($response->getContent())->toContain(route('shop.customers.account.orders.view', $orders[3]->id));
});

it('should count the orders and show the default address of the signed-in customer', function () {
    $customer = $this->loginAsCustomer();

    $this->createOrder(customer: $customer);

    $this->createOrder(customer: $customer);

    CustomerAddress::factory()->create(['customer_id' => $customer->id, 'default_address' => 0, 'city' => 'Geelong']);

    CustomerAddress::factory()->create(['customer_id' => $customer->id, 'default_address' => 1, 'city' => 'Ballarat']);

    $overview = new AccountOverview($customer);

    expect($overview->orderCount())->toBe(2)
        ->and($overview->addressCount())->toBe(2)
        ->and($overview->primaryAddress()->city)->toBe('Ballarat');

    $this->get(route('shop.customers.account.index'))
        ->assertOk()
        ->assertSee(trans('aquavault::app.account.delivery-address'))
        ->assertSee('Ballarat')
        ->assertDontSee('Geelong');
});

it('should invite a new customer to shop and to save an address', function () {
    $this->loginAsCustomer();

    $this->get(route('shop.customers.account.index'))
        ->assertOk()
        ->assertSee(trans('aquavault::app.account.no-orders'))
        ->assertSee(trans('aquavault::app.account.no-address'))
        ->assertDontSee(trans('aquavault::app.account.view-all-orders'));
});

it('should label each order status as the orders list does', function () {
    expect(AccountOverview::statusLabel(Order::STATUS_COMPLETED))->toBe([
        'class' => 'label-active',
        'label' => trans('shop::app.customers.account.orders.status.options.completed'),
    ])
        ->and(AccountOverview::statusLabel(Order::STATUS_PENDING_PAYMENT)['class'])->toBe('label-pending')
        ->and(AccountOverview::statusLabel('on_hold'))->toBe(['class' => 'label-info', 'label' => 'On hold']);
});

// ============================================================================
// Navigation
// ============================================================================

it('should mark the current account page in the navigation and offer sign out', function () {
    $this->loginAsCustomer();

    $content = $this->get(route('shop.customers.account.orders.index'))
        ->assertOk()
        ->assertSee(trans('aquavault::app.account.overview'))
        ->assertSee('id="avAccountLogout"', false)
        ->assertSee('action="'.route('shop.customer.session.destroy').'"', false)
        ->getContent();

    $activeLink = fn (string $url) => '#href="'.preg_quote($url, '#').'"\s+class="av-account-link is-active"\s+aria-current="page"#';

    expect($content)->toMatch($activeLink(route('shop.customers.account.orders.index')))
        ->not->toMatch($activeLink(route('shop.customers.account.index')));
});
