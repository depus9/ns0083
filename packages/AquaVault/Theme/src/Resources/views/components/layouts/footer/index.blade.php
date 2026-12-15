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
        'sort'      => 'asc',
        'limit'     => 6,
    ])))->take(6);

    $storeDetails = app(\AquaVault\Theme\Support\StoreDetails::class);

    $contact = $storeDetails->contact();

    $socialLinks = $storeDetails->socialLinks();

    $paymentBrands = $storeDetails->paymentBrands();

    $abn = $storeDetails->abn();

    $logo = app(\AquaVault\Theme\Support\BrandImages::class)->logo(150);

    $brandName = $channel->name ?: config('app.name');
@endphp

<footer
    class="av-footer mt-16 text-white max-sm:mt-10"
    @if ($section && $sectionRepository->isPreviewing())
        data-section-id="{{ $section->id }}"
        data-section-name="{{ $section->name }}"
    @endif
>
    <div class="container">
        {!! view_render_event('bagisto.shop.layout.footer.newsletter_subscription.before') !!}

        <!-- Newsletter -->
        @if (core()->getConfigData('customer.settings.newsletter.subscription'))
            <div class="flex items-center justify-between gap-8 av-grad-border-light border-b border-white/15 py-11 max-1060:flex-col max-1060:items-start max-md:py-8">
                <div class="grid gap-1.5">
                    <h2 class="text-2xl font-extrabold tracking-tight max-md:text-xl">
                        @lang('aquavault::app.footer.newsletter-title')
                    </h2>

                    <p class="text-sm text-white/75">
                        @lang('aquavault::app.footer.newsletter-text')
                    </p>
                </div>

                <x-shop::form
                    :action="route('shop.subscription.store')"
                    class="w-full max-w-115"
                    toolname="subscribe_to_newsletter"
                    tooldescription="{{ trans('shop::app.components.layouts.webmcp.subscribe-newsletter') }}"
                    toolautosubmit
                >
                    <div class="relative w-full">
                        <x-shop::form.control-group.control
                            type="email"
                            class="block h-13 w-full rounded-full! border-0 bg-white px-5 text-sm text-av-ink ltr:pr-36 rtl:pl-36"
                            name="email"
                            rules="required|email"
                            label="Email"
                            :aria-label="trans('shop::app.components.layouts.footer.email')"
                            placeholder="email@example.com"
                            toolparamdescription="{{ trans('shop::app.components.layouts.webmcp.subscribe-newsletter-email') }}"
                        />

                        <x-shop::form.control-group.error
                            class="text-white!"
                            control-name="email"
                        />

                        <button
                            type="submit"
                            class="absolute top-1.5 h-10 rounded-full bg-av-accent px-6 text-sm font-bold text-white transition hover:bg-[#a50d26] ltr:right-1.5 rtl:left-1.5"
                        >
                            @lang('shop::app.components.layouts.footer.subscribe')
                        </button>
                    </div>
                </x-shop::form>
            </div>
        @endif

        {!! view_render_event('bagisto.shop.layout.footer.newsletter_subscription.after') !!}

        <div class="grid grid-cols-[minmax(0,1.5fr)_repeat(4,minmax(0,1fr))] gap-10 py-11 max-xl:grid-cols-3 max-lg:grid-cols-1 max-lg:gap-0 max-md:py-8">
            <!-- Brand -->
            <div class="max-xl:col-span-3 max-lg:col-span-1 max-lg:pb-6">
                <a
                    href="{{ route('shop.home.index') }}"
                    class="inline-flex rounded-2xl bg-white px-4 py-3"
                >
                    <img
                        src="{{ $logo['url'] }}"
                        width="{{ $logo['width'] }}"
                        @if ($logo['height'])
                            height="{{ $logo['height'] }}"
                        @endif
                        class="h-auto w-30"
                        alt="{{ $channel->logo_alt ?: $brandName }}"
                        loading="lazy"
                    >
                </a>

                <p class="mt-5 max-w-80 text-sm leading-6 text-white/75">
                    @lang('aquavault::app.footer.about')
                </p>

                @if ($socialLinks)
                    <ul class="mt-5 flex gap-2.5">
                        @foreach ($socialLinks as $network => $url)
                            <li>
                                <a
                                    href="{{ $url }}"
                                    class="flex h-10 w-10 items-center justify-center rounded-full bg-white/12 text-white transition hover:bg-white hover:text-av-brand"
                                    target="_blank"
                                    rel="noopener"
                                    aria-label="@lang('aquavault::app.footer.social', ['network' => trans('aquavault::app.footer.social-networks.'.$network)])"
                                >
                                    <x-shop::layouts.footer.social-icon :network="$network" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <!-- Shop Column -->
            @php
                $shopLinks = $shopCategories
                    ->map(fn ($category) => ['title' => $category['name'], 'url' => url($category['slug'])])
                    ->push(['title' => trans('aquavault::app.footer.shop-all'), 'url' => route('shop.search.index')])
                    ->all();
            @endphp

            @foreach (array_merge([['heading' => trans('aquavault::app.footer.shop'), 'links' => $shopLinks]], $columns) as $column)
                <details class="av-footer-column group">
                    <summary class="av-footer-heading">
                        @if (filled($column['heading']))
                            <span v-pre>{{ $column['heading'] }}</span>
                        @else
                            <span class="sr-only">@lang('aquavault::app.footer.shop')</span>
                        @endif

                        <span
                            class="icon-arrow-down text-xl transition group-open:rotate-180 lg:hidden"
                            role="presentation"
                        ></span>
                    </summary>

                    <ul
                        class="grid gap-3 pb-2 text-sm max-lg:pb-5"
                        v-pre
                    >
                        @foreach ($column['links'] as $link)
                            <li>
                                <a
                                    href="{{ url($link['url']) }}"
                                    class="text-white/85 transition hover:text-white hover:underline"
                                >
                                    {{ $link['title'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endforeach

            <!-- Contact Column -->
            <div class="max-lg:pt-6">
                <h2 class="av-footer-heading">
                    @lang('aquavault::app.footer.contact')
                </h2>

                <ul
                    class="grid gap-3.5 text-sm"
                    v-pre
                >
                    @isset($contact['phone'])
                        <li>
                            <span class="sr-only">@lang('aquavault::app.footer.phone')</span>

                            <a
                                href="tel:{{ preg_replace('/[^0-9+]/', '', $contact['phone']) }}"
                                class="font-semibold text-white hover:underline"
                            >
                                {{ $contact['phone'] }}
                            </a>

                            @isset($contact['hours'])
                                <span class="block text-xs text-white/65">
                                    {{ $contact['hours'] }}
                                </span>
                            @endisset
                        </li>
                    @endisset

                    @isset($contact['email'])
                        <li>
                            <span class="sr-only">@lang('aquavault::app.footer.email')</span>

                            <a
                                href="mailto:{{ $contact['email'] }}"
                                class="break-all text-white/85 hover:text-white hover:underline"
                            >
                                {{ $contact['email'] }}
                            </a>
                        </li>
                    @endisset

                    @isset($contact['location'])
                        <li class="text-white/85">
                            <span class="sr-only">@lang('aquavault::app.footer.location')</span>

                            {{ $contact['location'] }}
                        </li>
                    @endisset

                    <li>
                        <a
                            href="{{ route('shop.home.contact_us') }}"
                            class="font-semibold text-[#9fc0ff] hover:underline"
                        >
                            @lang('aquavault::app.footer.contact-us')
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Bottom Bar -->
        <div class="flex items-center justify-between gap-4 av-grad-border-light border-t border-white/15 py-5 max-md:flex-col-reverse max-md:text-center">
            {!! view_render_event('bagisto.shop.layout.footer.footer_text.before') !!}

            <p class="text-xs text-white/70">
                <x-shop::layouts.footer.copyright>
                    @lang('aquavault::app.footer.copyright', ['year' => date('Y'), 'name' => $brandName])

                    @if ($abn)
                        <span aria-hidden="true">&middot;</span>

                        @lang('aquavault::app.footer.abn', ['abn' => $abn])
                    @endif
                </x-shop::layouts.footer.copyright>
            </p>

            {!! view_render_event('bagisto.shop.layout.footer.footer_text.after') !!}

            @if ($paymentBrands)
                <ul
                    class="flex flex-wrap justify-center gap-2"
                    aria-label="@lang('aquavault::app.footer.payment-methods')"
                >
                    @foreach ($paymentBrands as $brand)
                        <li class="rounded-md bg-white px-2.5 py-1.5 text-[11px] font-extrabold leading-none tracking-wide text-av-brand">
                            {{ $brand }}
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</footer>

{!! view_render_event('bagisto.shop.layout.footer.after') !!}
