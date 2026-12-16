<?php

// ============================================================================
// Admin White Label
// ============================================================================

it('should hide the powered by credit and help menu on the admin dashboard', function () {
    $this->loginAsAdmin();

    $this->get(route('admin.dashboard.index'))
        ->assertOk()
        ->assertSee(':has(> a[href^="https://bagisto.com"])', false)
        ->assertSee('a[href="'.route('admin.help.index').'"]', false);
});

it('should hide the powered by credit on the admin sign in page', function () {
    $this->get(route('admin.session.create'))
        ->assertOk()
        ->assertSee(':has(> a[href^="https://bagisto.com"])', false);
});
