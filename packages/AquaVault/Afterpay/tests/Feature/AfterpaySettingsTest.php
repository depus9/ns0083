<?php

// ============================================================================
// Admin Settings
// ============================================================================

it('should list the afterpay settings under payment methods', function () {
    $this->loginAsAdmin();

    $this->get(route('admin.configuration.index', ['sales', 'payment_methods']))
        ->assertOk()
        ->assertSeeText(trans('afterpay::app.admin.title'))
        ->assertSee('sales[payment_methods][afterpay][merchant_id]', false)
        ->assertSee('sales[payment_methods][afterpay][secret_key]', false);
});

it('should require a merchant id and secret key on the settings form once afterpay is switched on', function () {
    $fields = collect(collect(config('core'))->firstWhere('key', 'sales.payment_methods.afterpay')['fields'])
        ->whereIn('name', ['merchant_id', 'secret_key'])
        ->pluck('validation');

    expect($fields->all())->toBe(['required_if:active,1', 'required_if:active,1']);
});
