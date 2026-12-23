<?php

// ============================================================================
// Admin Settings
// ============================================================================

it('should list the zip settings under payment methods', function () {
    $this->loginAsAdmin();

    $this->get(route('admin.configuration.index', ['sales', 'payment_methods']))
        ->assertOk()
        ->assertSeeText(trans('zip::app.admin.title'))
        ->assertSee('sales[payment_methods][zip][api_key]', false)
        ->assertSee('sales[payment_methods][zip][minimum_order]', false)
        ->assertSee('sales[payment_methods][zip][maximum_order]', false);
});

it('should require an api key on the settings form once zip is switched on', function () {
    $field = collect(collect(config('core'))->firstWhere('key', 'sales.payment_methods.zip')['fields'])
        ->firstWhere('name', 'api_key');

    expect($field['validation'])->toBe('required_if:active,1');
});
