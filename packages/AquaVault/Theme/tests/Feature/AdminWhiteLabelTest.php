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

it('should hide the appearance menu from the admin sidebar', function () {
    $this->loginAsAdmin();

    $this->get(route('admin.dashboard.index'))
        ->assertOk()
        ->assertDontSee('href="'.route('admin.appearance.themes.index').'"', false);
});

it('should keep the appearance page reachable by url', function () {
    $this->loginAsAdmin();

    $this->get(route('admin.appearance.themes.index'))->assertOk();
});
