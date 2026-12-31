{!! view_render_event('bagisto.shop.layout.footer.before') !!}

@inject('sectionRepository', \Webkul\Theme\Repositories\SectionRepository::class)

@php
    $channel = core()->getCurrentChannel();

    $section = $sectionRepository->findOneOfType(
        \Webkul\Theme\Enums\SectionTypeEnum::FOOTER_LINKS->value,
        $channel->id,
        $channel->theme,
        app()->getLocale()
    );

    $sectionType = $section?->getTypeInstance();

    $sectionOptions = $sectionType?->sanitize((array) $section->options) ?? [];

    $columns = $sectionType instanceof \AquaVault\Theme\Sections\FooterLinks
        ? $sectionType->columns($sectionOptions)
        : collect($sectionOptions)
            ->map(fn ($links) => ['heading' => '', 'links' => array_values(array_filter((array) $links, fn ($link) => filled($link['title'] ?? null)))])
            ->filter(fn ($column) => filled($column['links']))
            ->values()
            ->all();

    $shopCategories = collect(app(\AquaVault\Theme\Support\CarouselData::class)->categories(route('shop.api.categories.index', [
        'parent_id' => $channel->root_category_id,
        'sort' => 'asc',
        'limit' => 12,
    ])))->sortByDesc(fn ($category) => in_array($category['slug'], ['live-plants', 'soil-stone-wood']))->take(7);

    $storeDetails = app(\AquaVault\Theme\Support\StoreDetails::class);

    $contact = $storeDetails->contact();

    $socialLinks = $storeDetails->socialLinks();

    $paymentBrands = app(\AquaVault\Aquascape\Support\PaymentIcons::class)->all();

    $abn = $storeDetails->abn();

    $shopLinks = $shopCategories
        ->map(fn ($category) => ['title' => $category['name'], 'url' => url($category['slug'])])
        ->push(['title' => trans('aquascape::app.nav.shop-all'), 'url' => route('shop.search.index')])
        ->all();

    $brandName = $channel->name ?: config('app.name');
@endphp

<!-- Grass Edge -->
<div
    class="aq-grass mt-24 max-lg:mt-16"
    style="--aq-edge: url('{{ bagisto_asset('images/edge.webp') }}')"
    aria-hidden="true"
></div>

<footer
    class="bg-av-brand-ink text-white"
    @if ($section && $sectionRepository->isPreviewing())
        data-section-id="{{ $section->id }}"
        data-section-name="{{ $section->name }}"
    @endif
>
    <div class="mx-auto max-w-[1400px] px-12 pb-9 pt-14 max-lg:px-5 max-lg:pt-9">
        {!! view_render_event('bagisto.shop.layout.footer.newsletter_subscription.before') !!}

        {!! view_render_event('bagisto.shop.layout.footer.newsletter_subscription.after') !!}

        <div class="flex justify-between gap-x-20 gap-y-12 max-xl:flex-col">
            <!-- Brand -->
            <div
                class="max-w-100 shrink-0"
                v-pre
            >
                <a
                    href="{{ route('shop.home.index') }}"
                    class="inline-block"
                >
                    @if ($brandName === \AquaVault\Aquascape\Console\Commands\ApplyBrand::NAME)
                        <img
                            src="{{ bagisto_asset('images/logo-light.svg') }}"
                            width="212"
                            height="58"
                            class="-ml-1.5"
                            loading="lazy"
                            alt="{{ $brandName }}"
                        >
                    @else
                        <span class="font-dmserif text-5xl">{{ $brandName }}</span>
                    @endif
                </a>

                <p class="mt-6 text-pretty text-lg leading-relaxed text-white/85">
                    @lang('aquascape::app.footer.ask')
                </p>

                <a
                    href="{{ route('shop.home.contact_us') }}"
                    class="mt-5 inline-flex min-h-12 items-center rounded-full bg-[#b5d99a] px-7 text-base font-bold text-av-brand-ink transition-colors hover:bg-white"
                >
                    @lang('aquavault::app.footer.contact-us')
                </a>

                @if ($contact)
                    <address class="mt-6 grid gap-1.5 text-[17px] not-italic text-white/85">
                        @isset($contact['phone'])
                            <a
                                href="tel:{{ preg_replace('/[^0-9+]/', '', $contact['phone']) }}"
                                class="justify-self-start font-bold text-white underline-offset-4 hover:underline"
                            >
                                {{ $contact['phone'] }}
                            </a>
                        @endisset

                        @isset($contact['email'])
                            <a
                                href="mailto:{{ $contact['email'] }}"
                                class="justify-self-start break-all font-bold text-white underline-offset-4 hover:underline"
                            >
                                {{ $contact['email'] }}
                            </a>
                        @endisset

                        @isset($contact['hours'])
                            <span>{{ $contact['hours'] }}</span>
                        @endisset

                        @isset($contact['location'])
                            <span>{{ $contact['location'] }}</span>
                        @endisset
                    </address>
                @endif

                @if ($socialLinks)
                    <ul class="mt-7 flex gap-3">
                        @foreach ($socialLinks as $network => $url)
                            <li>
                                <a
                                    href="{{ $url }}"
                                    class="flex h-11 w-11 items-center justify-center rounded-full bg-white/12 text-white transition-colors hover:bg-white hover:text-av-brand"
                                    target="_blank"
                                    rel="noopener"
                                    aria-label="@lang('aquascape::app.footer.social', ['network' => trans('aquavault::app.footer.social-networks.'.$network)])"
                                >
                                    <x-shop::layouts.footer.social-icon :network="$network" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <!-- Links -->
            <div class="flex flex-wrap gap-x-20 gap-y-10 max-xl:gap-x-16 max-md:gap-x-6">
                <nav
                    class="max-md:w-full"
                    aria-label="@lang('aquascape::app.footer.shop')"
                    v-pre
                >
                    <h2 class="mb-3 text-base font-bold text-[#b5d99a]">@lang('aquascape::app.footer.shop')</h2>

                    <ul class="grid grid-flow-col grid-rows-4 gap-x-12 gap-y-1 text-[17px] max-md:auto-cols-fr max-md:gap-x-6">
                        @foreach ($shopLinks as $link)
                            <li>
                                <a
                                    href="{{ $link['url'] }}"
                                    class="inline-block py-1.5 underline-offset-4 hover:underline"
                                >
                                    {{ $link['title'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>

                @foreach ($columns as $column)
                    <nav
                        class="max-md:w-[calc(50%-12px)]"
                        aria-label="{{ $column['heading'] ?: trans('aquascape::app.footer.more') }}"
                        v-pre
                    >
                        @if (filled($column['heading']))
                            <h2 class="mb-3 text-base font-bold text-[#b5d99a]">{{ $column['heading'] }}</h2>
                        @endif

                        <ul class="grid gap-1 text-[17px]">
                            @foreach ($column['links'] as $link)
                                <li>
                                    <a
                                        href="{{ url($link['url']) }}"
                                        class="inline-block py-1.5 underline-offset-4 hover:underline"
                                    >
                                        {{ $link['title'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                @endforeach
            </div>
        </div>

        <!-- Small Print -->
        <div class="mt-14 flex flex-wrap items-center justify-between gap-x-8 gap-y-5 border-t border-white/20 pt-7 max-lg:mt-11">
            {!! view_render_event('bagisto.shop.layout.footer.footer_text.before') !!}

            <div class="text-[15px] text-white/80">
                <x-shop::layouts.footer.copyright>
                    @lang('aquavault::app.footer.copyright', ['year' => date('Y'), 'name' => $brandName])

                    @if ($abn)
                        @lang('aquavault::app.footer.abn', ['abn' => $abn])
                    @endif
                </x-shop::layouts.footer.copyright>
            </div>

            {!! view_render_event('bagisto.shop.layout.footer.footer_text.after') !!}

            @if ($paymentBrands)
                <ul
                    class="flex flex-wrap gap-2 max-md:-order-1 max-md:gap-x-1.5"
                    aria-label="@lang('aquavault::app.footer.payment-methods')"
                >
                    @foreach ($paymentBrands as $code => $brand)
                        <li>
                            <img
                                src="{{ bagisto_asset('images/pay/'.$code.'.svg') }}"
                                width="50"
                                height="32"
                                class="rounded-[4px] ring-1 ring-white/15 max-md:h-auto max-md:w-[42px]"
                                loading="lazy"
                                alt="{{ $brand }}"
                            >
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</footer>

{!! view_render_event('bagisto.shop.layout.footer.after') !!}
