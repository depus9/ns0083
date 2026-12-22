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
