<?php

use AquaVault\Theme\Database\Seeders\SectionTableSeeder;
use AquaVault\Theme\Sections\FooterLinks;
use AquaVault\Theme\Support\StoreDetails;
use Spatie\ResponseCache\Facades\ResponseCache;
use Webkul\Core\Core as BaseCore;
use Webkul\Core\Facades\Core;
use Webkul\Theme\SectionSchema;

use function Pest\Laravel\seed;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    ResponseCache::clear();
});

// ============================================================================
// Footer Links Section
// ============================================================================

it('should handle the footer links of the AquaVault theme with headed columns', function () {
    $type = app(SectionSchema::class)->type(SectionTableSeeder::THEME_CODE, 'footer_links');

    expect($type)->toBeInstanceOf(FooterLinks::class)
        ->and(collect($type->getFields()[0]['fields'])->pluck('key')->all())->toBe(['heading', 'links']);
});

it('should store each column heading beside its links and read them back in order', function () {
    $type = app(FooterLinks::class);

    $stored = $type->prepareForStorage(['columns' => [
        ['heading' => ' Help ', 'links' => [['title' => 'Delivery', 'url' => 'page/shipping-policy'], ['title' => '', 'url' => '']]],
        ['heading' => 'Empty', 'links' => [['title' => '', 'url' => '']]],
        ['heading' => 'About', 'links' => [['title' => 'About us', 'url' => 'page/about-us']]],
    ]]);

    expect($stored)->toBe([
        'heading_1' => 'Help',
        'column_1' => [['title' => 'Delivery', 'url' => 'page/shipping-policy']],
        'heading_2' => 'About',
        'column_2' => [['title' => 'About us', 'url' => 'page/about-us']],
    ])
        ->and($type->prepareForEditor($stored)['columns'][1])->toBe([
            'heading' => 'About',
            'links' => [['title' => 'About us', 'url' => 'page/about-us']],
        ]);
});

it('should keep at most three columns of links', function () {
    $columns = collect(range(1, 5))->map(fn ($number) => [
        'heading' => 'Column '.$number,
        'links' => [['title' => 'Link '.$number, 'url' => 'page/'.$number]],
    ])->all();

    $stored = app(FooterLinks::class)->prepareForStorage(['columns' => $columns]);

    expect(array_keys($stored))->toBe(['heading_1', 'column_1', 'heading_2', 'column_2', 'heading_3', 'column_3']);
});

// ============================================================================
// Storefront Footer
// ============================================================================

it('should render the headed columns, the shop column and a copyright under the channel name', function () {
    $channel = $this->createAquaVaultChannel();

    seed(SectionTableSeeder::class);

    $this->getOnChannel($channel)
        ->assertOk()
        ->assertSeeInOrder([
            trans('aquavault::app.footer.shop'),
            trans('aquavault::app.footer.shop-all'),
            trans('aquavault::app.seeders.sections.footer.help'),
            trans('aquavault::app.seeders.sections.footer.shipping-policy'),
            trans('aquavault::app.seeders.sections.footer.about'),
            trans('aquavault::app.footer.contact'),
        ])
        ->assertSee(trans('aquavault::app.footer.copyright', ['year' => date('Y'), 'name' => $channel->name]))
        ->assertDontSee('Webkul Software');
});

it('should leave out the contact details, social links and payment badges that are not set', function () {
    $channel = $this->createAquaVaultChannel();

    $this->getOnChannel($channel)
        ->assertOk()
        ->assertDontSee('href="tel:', false)
        ->assertDontSee('href="mailto:', false)
        ->assertDontSee(trans('aquavault::app.footer.payment-methods'))
        ->assertDontSee(trans('aquavault::app.footer.social', ['network' => 'Facebook']));
});

it('should show the store details, social links and payment badges the operator sets', function () {
    core()->getDefaultChannel()->update(['theme' => SectionTableSeeder::THEME_CODE]);

    Core::clearResolvedInstance(BaseCore::class);

    $this->setConfig([
        'general.content.store_details.phone' => '(03) 9123 4567',
        'general.content.store_details.email' => 'help@shop.test',
        'general.content.store_details.abn' => '12 345 678 901',
        'general.content.social_links.instagram' => 'https://instagram.com/shop',
        'general.content.social_links.facebook' => 'javascript:alert(1)',
        'general.content.payment_badges.brands' => 'paypal,visa',
    ]);

    $this->get(route('shop.home.index'))
        ->assertOk()
        ->assertSee('href="tel:0391234567"', false)
        ->assertSee('href="mailto:help@shop.test"', false)
        ->assertSee(trans('aquavault::app.footer.abn', ['abn' => '12 345 678 901']))
        ->assertSee('href="https://instagram.com/shop"', false)
        ->assertDontSee('javascript:alert(1)', false)
        ->assertSeeInOrder([trans('aquavault::app.footer.payment-methods'), 'Visa', 'PayPal']);
});

it('should offer the store details, social links and payment badges as settings', function () {
    $items = collect(config('core'))->keyBy('key');

    expect($items->get('general.content.store_details')['fields'])->toHaveCount(5)
        ->and(collect($items->get('general.content.social_links')['fields'])->pluck('name')->all())->toBe(StoreDetails::SOCIAL_NETWORKS)
        ->and(collect($items->get('general.content.payment_badges')['fields'][0]['options'])->pluck('value')->all())->toBe(array_keys(StoreDetails::PAYMENT_BRANDS));
});

it('should render the footer settings on the admin content configuration page', function () {
    $this->loginAsAdmin();

    $this->get(route('admin.configuration.index', ['general', 'content']))
        ->assertOk()
        ->assertSee(trans('aquavault::app.admin.store-details.title'))
        ->assertSee(trans('aquavault::app.admin.social-links.instagram'))
        ->assertSee(trans('aquavault::app.admin.payment-badges.brands'));
});
