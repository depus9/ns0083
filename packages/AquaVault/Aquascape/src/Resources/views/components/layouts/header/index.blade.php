@php
    $channel = core()->getCurrentChannel();

    $logo = app(\AquaVault\Theme\Support\BrandImages::class)->logo(144);

    $categories = collect(app(\AquaVault\Theme\Support\CarouselData::class)->categories(route('shop.api.categories.index', [
        'parent_id' => $channel->root_category_id,
        'sort' => 'asc',
        'limit' => 12,
    ])));

    $plantsFirst = $categories->sortByDesc(fn ($category) => in_array($category['slug'], ['live-plants', 'soil-stone-wood']))->values();

    $hasSwitchers = $channel->currencies()->count() > 1 || $channel->locales()->count() > 1;
@endphp

{!! view_render_event('bagisto.shop.layout.header.before') !!}

@if (
    $hasSwitchers
    || core()->getConfigData('general.content.header_offer.redirection_title')
)
    <div class="max-lg:hidden">
        <x-shop::layouts.header.desktop.top />
    </div>
@endif

<v-aq-header>
    <header class="aq-header px-3 pt-3 lg:px-6 lg:pt-4">
        <div class="aq-bar">
            <img
                src="{{ $logo['url'] }}"
                width="{{ $logo['width'] }}"
                alt="{{ $channel->logo_alt ?: config('app.name') }}"
            >
        </div>
    </header>
</v-aq-header>

{!! view_render_event('bagisto.shop.layout.header.after') !!}

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-aq-header-template"
    >
        <header
            class="aq-header px-3 pt-3 lg:px-6 lg:pt-4"
            :class="{ 'is-away': isAway }"
        >
            <div class="relative">
                <div class="aq-bar">
                    <!-- Phone Menu Button -->
                    <button
                        type="button"
                        class="icon-hamburger -ml-2 flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center text-2xl text-av-brand lg:hidden"
                        aria-label="@lang('aquascape::app.nav.menu')"
                        @click="$refs.menu.showModal()"
                    ></button>

                    <!-- Logo -->
                    <a
                        href="{{ route('shop.home.index') }}"
                        class="shrink-0"
                    >
                        <img
                            src="{{ $logo['url'] }}"
                            width="{{ $logo['width'] }}"
                            @if ($logo['height'])
                                height="{{ $logo['height'] }}"
                            @endif
                            class="max-lg:max-h-9 max-lg:w-auto"
                            alt="{{ $channel->logo_alt ?: config('app.name') }}"
                        >
                    </a>

                    <!-- Categories -->
                    <nav
                        class="flex h-10 min-w-0 flex-wrap items-center gap-x-6 overflow-hidden text-[15px] font-bold text-av-brand max-lg:hidden"
                        aria-label="@lang('aquascape::app.nav.main')"
                        v-pre
                    >
                        @foreach ($plantsFirst->take(5) as $index => $category)
                            <a
                                href="{{ url($category['slug']) }}"
                                @class([
                                    'whitespace-nowrap py-2 underline-offset-8 hover:underline hover:decoration-2',
                                    'max-xl:hidden' => $index > 2,
                                ])
                            >
                                {{ $category['name'] }}
                            </a>
                        @endforeach
                    </nav>

                    <!-- Search -->
                    <form
                        action="{{ route('shop.search.index') }}"
                        method="GET"
                        role="search"
                        class="relative ml-auto flex h-11 w-full max-w-80 items-center gap-2 rounded-full bg-av-surface-3 px-4 transition focus-within:bg-white focus-within:ring-2 focus-within:ring-av-brand max-lg:hidden"
                    >
                        <span
                            class="icon-search text-xl text-av-brand"
                            role="presentation"
                        ></span>

                        <input
                            type="search"
                            name="query"
                            value="{{ request('query') }}"
                            class="min-w-0 flex-1 border-0 bg-transparent text-[15px] text-av-ink outline-hidden placeholder:text-av-muted"
                            placeholder="@lang('aquascape::app.nav.search-placeholder')"
                            aria-label="@lang('aquascape::app.nav.search')"
                            required
                        >

                        <x-shop::layouts.header.search-suggest size="compact" />
                    </form>

                    <div class="flex shrink-0 items-center gap-4 text-av-brand max-lg:ml-auto max-lg:gap-2">
                        <button
                            type="button"
                            class="icon-search flex h-11 w-11 cursor-pointer items-center justify-center text-2xl lg:hidden"
                            aria-label="@lang('aquascape::app.nav.search')"
                            :aria-expanded="isSearching"
                            @click="toggleSearch"
                        ></button>

                        <a
                            href="{{ route('shop.customers.account.wishlist.index') }}"
                            class="icon-heart text-[26px] max-lg:hidden"
                            aria-label="@lang('aquascape::app.nav.wishlist')"
                        ></a>

                        <a
                            href="{{ route('shop.customers.account.index') }}"
                            class="icon-users text-[26px] max-lg:hidden"
                            aria-label="@lang('aquascape::app.nav.account')"
                        ></a>

                        @if (core()->getConfigData('sales.checkout.shopping_cart.cart_page'))
                            <div
                                class="flex h-11 min-w-11 items-center justify-center"
                                data-cart-target
                            >
                                @include('shop::checkout.cart.mini-cart')
                            </div>
                        @endif
                    </div>
                </div>

                <img
                    class="aq-swimmer"
                    src="{{ bagisto_asset('images/fish.webp') }}"
                    alt=""
                >

                <!-- Phone Search -->
                <form
                    action="{{ route('shop.search.index') }}"
                    method="GET"
                    role="search"
                    class="absolute inset-x-0 top-full mt-2 flex items-center rounded-full bg-white p-1.5 shadow-[0_10px_30px_-18px_rgb(12_42_32/.45)] lg:hidden"
                    v-if="isSearching"
                >
                    <input
                        type="search"
                        name="query"
                        ref="phoneSearch"
                        class="h-12 min-w-0 flex-1 rounded-full border-0 bg-av-surface-3 px-5 text-base text-av-ink outline-hidden placeholder:text-av-muted focus:ring-2 focus:ring-av-brand"
                        placeholder="@lang('aquascape::app.nav.search-placeholder')"
                        aria-label="@lang('aquascape::app.nav.search')"
                        required
                    >

                    <x-shop::layouts.header.search-suggest size="phone" />
                </form>
            </div>

            <!-- Phone Menu -->
            <dialog
                ref="menu"
                class="aq-menu"
                aria-label="@lang('aquascape::app.nav.menu')"
                @click.self="$refs.menu.close()"
            >
                <div class="flex h-15 shrink-0 items-center justify-between pl-5 pr-2">
                    <img
                        class="max-h-9 w-auto"
                        src="{{ $logo['url'] }}"
                        width="{{ $logo['width'] }}"
                        alt=""
                    >

                    <button
                        type="button"
                        class="icon-cancel flex h-11 w-11 cursor-pointer items-center justify-center text-2xl"
                        aria-label="@lang('aquascape::app.nav.close')"
                        @click="$refs.menu.close()"
                    ></button>
                </div>

                <nav
                    class="grid flex-1 content-start overflow-y-auto px-5 pb-6 pt-3 font-dmserif text-[32px] leading-[1.5] text-av-brand"
                    v-pre
                >
                    @foreach ($plantsFirst as $category)
                        <a href="{{ url($category['slug']) }}">{{ $category['name'] }}</a>
                    @endforeach

                    <a href="{{ route('shop.search.index') }}">@lang('aquascape::app.nav.shop-all')</a>
                </nav>

                <!-- Account And Wishlist -->
                <div class="grid shrink-0 grid-cols-[1.4fr_1fr] gap-2 p-3">
                    <a
                        href="{{ route('shop.customers.account.index') }}"
                        class="aq-menu-link"
                    >
                        <span
                            class="icon-users"
                            role="presentation"
                        ></span>

                        @lang('aquascape::app.nav.sign-in-or-account')
                    </a>

                    <a
                        href="{{ route('shop.customers.account.wishlist.index') }}"
                        class="aq-menu-link"
                    >
                        <span
                            class="icon-heart"
                            role="presentation"
                        ></span>

                        @lang('aquascape::app.nav.wishlist')
                    </a>
                </div>
            </dialog>
        </header>
    </script>

    <script type="module">
        app.component('v-aq-header', {
            template: '#v-aq-header-template',

            data() {
                return {
                    isAway: false,

                    isSearching: false,

                    lastY: 0,
                };
            },

            mounted() {
                window.addEventListener('scroll', this.onScroll, { passive: true });
            },

            beforeUnmount() {
                window.removeEventListener('scroll', this.onScroll);
            },

            methods: {
                /**
                 * Slip the header away on the way down and bring it back on the way up.
                 */
                onScroll() {
                    const y = window.scrollY;

                    if (Math.abs(y - this.lastY) < 8) {
                        return;
                    }

                    this.isAway = y > this.lastY
                        && y > 240
                        && ! this.isSearching;

                    this.lastY = y;

                    document.documentElement.classList.toggle('aq-header-away', this.isAway);
                },

                /**
                 * Open the phone search with the keyboard ready, or close it.
                 */
                toggleSearch() {
                    this.isSearching = ! this.isSearching;

                    this.$nextTick(() => this.$refs.phoneSearch?.focus());
                },
            },
        });
    </script>
@endPushOnce
