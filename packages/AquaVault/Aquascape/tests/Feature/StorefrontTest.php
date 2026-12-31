<?php

use AquaVault\Aquascape\Support\HeroSlides;
use Illuminate\Support\Facades\Storage;
use Spatie\ResponseCache\Facades\ResponseCache;
use Webkul\Core\Models\CoreConfig;
use Webkul\Product\Models\ProductAttributeValue;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

beforeEach(function () {
    Storage::fake();

    config(['responsecache.enabled' => false]);

    ResponseCache::clear();

    $this->useAquascape();
});

// ============================================================================
// Pages
// ============================================================================

it('should show the plant hero, places, tank builder and styles on the homepage', function () {
    get('/')
        ->assertOk()
        ->assertSee('v-plant-hero', false)
        ->assertSeeText(trans('aquascape::app.seeders.sections.hero.heading'))
        ->assertSeeText(trans('aquascape::app.seeders.sections.places.heading'))
        ->assertSee('v-tank-builder', false)
        ->assertSeeText(trans('aquascape::app.seeders.sections.styles.heading'));
});

it('should ask about the tank on a plant and leave the question out for anything else', function () {
    get('/'.$this->demoProduct('java-fern')->url_key)
        ->assertOk()
        ->assertSee(trans('aquascape::app.tank.question'));

    get('/'.$this->demoProduct('mountain-stone')->url_key)
        ->assertOk()
        ->assertDontSee(trans('aquascape::app.tank.question'));
});

it('should show the listing, search, cart and sign-in pages', function (string $path) {
    get($path)->assertOk()->assertSee('aq-header', false);
})->with(['/live-plants', '/search?query=fern', '/checkout/cart', '/customer/login', '/customer/register']);

it('should show a signed-in customer their account', function (string $route) {
    $this->loginAsCustomer();

    get(route($route))->assertOk()->assertSee('aq-account-nav', false);
})->with([
    'shop.customers.account.index',
    'shop.customers.account.orders.index',
    'shop.customers.account.addresses.index',
    'shop.customers.account.profile.index',
]);

// ============================================================================
// Hero Slides
// ============================================================================

it('should leave a hidden, missing or unnamed product out of the hero', function () {
    $sword = $this->demoProduct('amazon-sword');

    ProductAttributeValue::query()
        ->where('product_id', $sword->id)
        ->whereHas('attribute', fn ($query) => $query->where('code', 'status'))
        ->update(['boolean_value' => 0]);

    themes()->set('aquascape');

    $slides = app(HeroSlides::class)->for([
        ['sku' => 'demo-java-fern', 'note' => 'Easy', 'color' => '#cfe4d6'],
        ['sku' => 'demo-amazon-sword', 'color' => '#cfe4d6'],
        ['sku' => 'demo-nothing', 'color' => '#cfe4d6'],
        ['color' => '#cfe4d6'],
    ]);

    expect($slides)->toHaveCount(1)
        ->and($slides[0]['name'])->toBe('Java Fern')
        ->and($slides[0]['needs']['light_level']['rank'])->toBe(0);
});

// ============================================================================
// Plant Facts
// ============================================================================

it('should tell the listing what each plant needs', function () {
    $response = getJson(route('shop.api.products.index', ['sort' => 'name-asc', 'limit' => 48]))->assertOk();

    $products = collect($response->json('data'))->keyBy('sku');

    expect($products['demo-monte-carlo']['facts']['needs']['light_level'])->toBe(['label' => 'High', 'rank' => 2])
        ->and($products['demo-monte-carlo']['facts']['needs']['co2_need']['rank'])->toBe(2)
        ->and($products['demo-mountain-stone']['facts']['needs'] ?? [])->toBe([]);
});

// ============================================================================
// Footer
// ============================================================================

it('should show the social links and the cards of the payment methods set up, without a newsletter form', function () {
    foreach ([
        'general.content.social_links.instagram' => 'https://instagram.com/shop',
        'sales.payment_methods.stripe.active' => '1',
        'sales.payment_methods.stripe.sandbox' => '0',
        'sales.payment_methods.stripe.api_key' => 'sample-key',
        'sales.payment_methods.stripe.api_publishable_key' => 'sample-publishable-key',
        'sales.payment_methods.paypal_standard.active' => '1',
        'customer.settings.newsletter.subscription' => '1',
    ] as $code => $value) {
        CoreConfig::query()->where('code', $code)->delete();

        CoreConfig::query()->create([
            'code' => $code,
            'value' => $value,
            'channel_code' => core()->getDefaultChannel()->code,
            'locale_code' => 'en',
        ]);
    }

    get('/')
        ->assertOk()
        ->assertSee('href="https://instagram.com/shop"', false)
        ->assertSee('alt="Visa"', false)
        ->assertDontSee('alt="PayPal"', false)
        ->assertDontSee(route('shop.subscription.store'), false);
});

it('should show no payment icons while the payment methods hold only sample accounts', function () {
    get('/')
        ->assertOk()
        ->assertDontSee(trans('aquavault::app.footer.payment-methods'));
});
