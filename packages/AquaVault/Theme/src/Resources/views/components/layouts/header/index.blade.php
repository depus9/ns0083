@php
    $logo = app(\AquaVault\Theme\Support\BrandImages::class)->logo(131);

    $compactLogo = app(\AquaVault\Theme\Support\BrandImages::class)->logo(96);

    $compactCategories = collect(app(\AquaVault\Theme\Support\CarouselData::class)->categories(route('shop.api.categories.index', [
        'parent_id' => core()->getCurrentChannel()->root_category_id,
        'sort'      => 'asc',
        'limit'     => 6,
    ])))->take(6);
@endphp

{!! view_render_event('bagisto.shop.layout.header.before') !!}

<div class="max-lg:hidden">
    <x-shop::layouts.header.desktop.top />
</div>

<header class="relative z-10 border-b border-av-line bg-white has-[.z-70:not([style*='display:_none'])]:z-60 lg:border-b-0">
    <v-header-switcher>
        <!-- Desktop Header Shimmer -->
        <div class="max-lg:hidden">
            <div class="container flex min-h-20 items-center gap-8">
                <!-- Logo -->
                <img
                    class="block shrink-0"
                    src="{{ $logo['url'] }}"
                    width="{{ $logo['width'] }}"
                    @if ($logo['height'])
                        height="{{ $logo['height'] }}"
                    @endif
                    alt="{{ core()->getCurrentChannel()->logo_alt ?: config('app.name') }}"
                >

                <!-- Search Bar Shimmer -->
                <span
                    class="shimmer block h-12 flex-1 rounded-[10px]"
                    role="presentation"
                >
                </span>

                <!-- Right Navigation Icons Shimmer -->
                <div class="flex shrink-0 gap-x-6">
                    <span
                        class="shimmer h-10 w-10 rounded-full"
                        role="presentation"
                    >
                    </span>

                    <span
                        class="shimmer h-10 w-10 rounded-full"
                        role="presentation"
                    >
                    </span>

                    <span
                        class="shimmer h-10 w-10 rounded-full"
                        role="presentation"
                    >
                    </span>
                </div>
            </div>

            <!-- Categories Shimmer -->
            <div class="border-t border-av-line">
                <div class="container flex h-12 items-center gap-6">
                    <span
                        class="shimmer h-5 w-24 rounded-sm"
                        role="presentation"
                    >
                    </span>

                    <span
                        class="shimmer h-5 w-24 rounded-sm"
                        role="presentation"
                    >
                    </span>

                    <span
                        class="shimmer h-5 w-24 rounded-sm"
                        role="presentation"
                    >
                    </span>

                    <span
                        class="shimmer h-5 w-24 rounded-sm"
                        role="presentation"
                    >
                    </span>
                </div>
            </div>
        </div>

        <!-- Mobile Header Shimmer -->
        <div class="flex flex-wrap gap-4 px-4 pb-4 pt-6 shadow-xs lg:hidden">
            <div class="flex w-full items-center justify-between">
                <!-- Left Navigation -->
                <div class="flex items-center gap-x-1.5">
                    <!-- Hamburger Menu Shimmer -->
                    <span
                        class="shimmer block h-6 w-6 rounded-sm"
                        role="presentation"
                    >
                    </span>

                    <!-- Logo -->
                    <img
                        class="block shrink-0"
                        src="{{ $logo['url'] }}"
                        width="{{ $logo['width'] }}"
                        @if ($logo['height'])
                            height="{{ $logo['height'] }}"
                        @endif
                        alt="{{ core()->getCurrentChannel()->logo_alt ?: config('app.name') }}"
                    >
                </div>

                <!-- Right Navigation Icons -->
                <div class="flex items-center gap-x-5 max-md:gap-x-4">
                    <!-- Compare Icon Shimmer -->
                    <span
                        class="shimmer block h-6 w-6 rounded-sm"
                        role="presentation"
                    >
                    </span>

                    <!-- Cart Icon Shimmer -->
                    <span
                        class="shimmer block h-6 w-6 rounded-sm"
                        role="presentation"
                    >
                    </span>

                    <!-- Profile Icon Shimmer -->
                    <span
                        class="shimmer block h-6 w-6 rounded-sm"
                        role="presentation"
                    >
                    </span>
                </div>
            </div>

            <!-- Search Bar Shimmer -->
            <div class="flex w-full items-center">
                <div class="relative w-full">
                    <span
                        class="shimmer block h-10.5 w-full rounded-xl px-11 py-3.5 max-md:rounded-lg"
                        role="presentation"
                    >
                    </span>
                </div>
            </div>
        </div>
    </v-header-switcher>
</header>

<v-av-compact-header></v-av-compact-header>

{!! view_render_event('bagisto.shop.layout.header.after') !!}

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-header-switcher-template"
    >
        <v-desktop-header v-if="isDesktop"></v-desktop-header>

        <v-mobile-header v-else></v-mobile-header>
    </script>

    <script type="module">
        app.component('v-header-switcher', {
            template: '#v-header-switcher-template',

            data() {
                return {
                    isDesktop: window.innerWidth >= 1024
                }
            },

            mounted() {
                this.media = window.matchMedia('(min-width: 1024px)');

                this.media.addEventListener('change', this.handleMedia);
            },

            beforeUnmount() {
                this.media.removeEventListener('change', this.handleMedia);
            },

            methods: {
                /**
                 * Switch between the desktop and mobile header as the viewport crosses the breakpoint.
                 */
                handleMedia(e) {
                    this.isDesktop = e.matches;
                }
            }
        });

        app.component('v-desktop-header', {
            template: '#v-desktop-header-template'
        });

        app.component('v-mobile-header', {
            template: '#v-mobile-header-template'
        });
    </script>

    <script
        type="text/x-template"
        id="v-av-compact-header-template"
    >
        <div
            class="av-compact-header"
            :class="{ 'is-visible': isVisible }"
            v-bind="isVisible ? {} : { inert: '', 'aria-hidden': 'true' }"
        >
            <div class="container flex h-16 items-center gap-7 max-lg:gap-4">
                <a
                    href="{{ route('shop.home.index') }}"
                    class="shrink-0"
                >
                    <img
                        class="block"
                        src="{{ $compactLogo['url'] }}"
                        width="{{ $compactLogo['width'] }}"
                        @if ($compactLogo['height'])
                            height="{{ $compactLogo['height'] }}"
                        @endif
                        alt="{{ core()->getCurrentChannel()->logo_alt ?: config('app.name') }}"
                    >
                </a>

                @if ($compactCategories->isNotEmpty())
                    <nav
                        class="flex shrink-0 items-center gap-5 text-sm font-semibold text-av-ink max-xl:hidden"
                        aria-label="@lang('aquavault::app.header.compact.categories')"
                    >
                        @foreach ($compactCategories as $category)
                            <a
                                href="{{ url($category['slug']) }}"
                                class="transition hover:text-av-primary"
                            >
                                {{ $category['name'] }}
                            </a>
                        @endforeach
                    </nav>
                @endif

                <form
                    action="{{ route('shop.search.index') }}"
                    method="GET"
                    role="search"
                    class="relative flex h-10 min-w-0 flex-1 items-center gap-2 rounded-full border border-av-line bg-av-surface-2 px-4 transition focus-within:border-av-primary max-md:hidden"
                >
                    <span
                        class="icon-search text-xl text-av-muted"
                        role="presentation"
                    ></span>

                    <input
                        type="search"
                        name="query"
                        class="min-w-0 flex-1 border-0 bg-transparent text-sm text-av-ink outline-hidden placeholder:text-av-muted"
                        placeholder="@lang('aquavault::app.header.bottom.search-placeholder')"
                        aria-label="@lang('aquavault::app.header.compact.search')"
                        minlength="{{ core()->getConfigData('catalog.products.search.min_query_length') }}"
                        maxlength="{{ core()->getConfigData('catalog.products.search.max_query_length') }}"
                        required
                    >

                    <x-shop::layouts.header.search-suggest size="compact" />
                </form>

                <div class="flex items-center gap-4 ltr:ml-auto rtl:mr-auto">
                    <a
                        href="{{ route('shop.search.index') }}"
                        class="icon-search text-2xl text-av-ink md:hidden"
                        aria-label="@lang('aquavault::app.header.compact.search')"
                    ></a>

                    @if (core()->getConfigData('customer.settings.wishlist.wishlist_option'))
                        <a
                            href="{{ route('shop.customers.account.wishlist.index') }}"
                            class="icon-heart text-2xl text-av-ink transition hover:text-av-primary"
                            aria-label="@lang('aquavault::app.header.bottom.wishlist-title')"
                        ></a>
                    @endif

                    <a
                        href="{{ route('shop.customers.account.index') }}"
                        class="icon-users text-2xl text-av-ink transition hover:text-av-primary"
                        aria-label="@lang('aquavault::app.header.compact.account')"
                    ></a>

                    <a
                        href="{{ route('shop.checkout.cart.index') }}"
                        class="flex h-10 items-center gap-2 rounded-full bg-av-brand px-4 text-sm font-bold text-white transition hover:bg-av-brand-dark"
                    >
                        <span
                            class="icon-cart text-xl"
                            role="presentation"
                        ></span>

                        <span v-text="cartLabel"></span>
                    </a>
                </div>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-av-compact-header', {
            template: '#v-av-compact-header-template',

            data() {
                return {
                    isVisible: false,

                    cart: null,

                    cartTitle: @json(trans('aquavault::app.header.bottom.cart-title')),

                    ticking: false,
                };
            },

            computed: {
                /**
                 * The cart button's text: the item count and subtotal once known, otherwise just "Cart".
                 */
                cartLabel() {
                    if (! this.cart?.qty) {
                        return this.cartTitle;
                    }

                    return this.cart.qty + ' · ' + this.cart.total;
                },
            },

            mounted() {
                this.$emitter.on('aquavault:cart', this.setCart);

                this.$emitter.emit('aquavault:cart-request');

                window.addEventListener('scroll', this.onScroll, { passive: true });

                this.update();
            },

            beforeUnmount() {
                this.$emitter.off('aquavault:cart', this.setCart);

                window.removeEventListener('scroll', this.onScroll);
            },

            methods: {
                /**
                 * Keep the cart count and total the mini cart shares.
                 */
                setCart(cart) {
                    this.cart = cart;
                },

                /**
                 * Check the scroll position at most once a frame.
                 */
                onScroll() {
                    if (this.ticking) {
                        return;
                    }

                    this.ticking = true;

                    requestAnimationFrame(() => {
                        this.update();

                        this.ticking = false;
                    });
                },

                /**
                 * Show the bar once the full header is well out of view, hiding it again near the top.
                 */
                update() {
                    const y = window.scrollY;

                    if (y > 420) {
                        this.isVisible = true;
                    } else if (y < 300) {
                        this.isVisible = false;
                    }
                },
            },
        });
    </script>

    <script
        type="text/x-template"
        id="v-desktop-header-template"
    >
        <x-shop::layouts.header.desktop />
    </script>

    <script
        type="text/x-template"
        id="v-mobile-header-template"
    >
        <x-shop::layouts.header.mobile />
    </script>
@endPushOnce
