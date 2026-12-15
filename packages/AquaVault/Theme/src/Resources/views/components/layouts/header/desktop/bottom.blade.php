{!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.before') !!}

@php
    $maxQueryLength = ((int) core()->getConfigData('search_engines.elastic.settings.max_query_length')) ?: 1000;

    $minQueryLength = (int) core()->getConfigData('search_engines.elastic.settings.min_query_length');

    $minQueryLength = $minQueryLength > 0 && $minQueryLength <= $maxQueryLength ? $minQueryLength : 0;

    $hasImageSearch = (bool) core()->getConfigData('catalog.products.settings.image_search');
@endphp

<div class="w-full">
    <!-- Logo, Search And Actions -->
    <div class="bg-white">
        <div class="container flex min-h-19 items-center gap-8 py-3 max-1180:gap-5">
            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.logo.before') !!}

            <a
                href="{{ route('shop.home.index') }}"
                class="shrink-0"
                aria-label="@lang('shop::app.components.layouts.header.desktop.bottom.bagisto')"
            >
                @php($logo = app(\AquaVault\Theme\Support\BrandImages::class)->logo(131))

                <img
                    src="{{ $logo['url'] }}"
                    width="{{ $logo['width'] }}"
                    @if ($logo['height'])
                        height="{{ $logo['height'] }}"
                    @endif
                    alt="{{ core()->getCurrentChannel()->logo_alt ?: config('app.name') }}"
                >
            </a>

            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.logo.after') !!}

            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.search_bar.before') !!}

            <!-- Search Bar Container -->
            <div class="relative min-w-0 max-w-165 flex-1">
                <form
                    action="{{ route('shop.search.index') }}"
                    class="flex h-12 items-stretch overflow-hidden rounded-[10px] border-2 border-av-brand bg-white transition focus-within:shadow-[0_0_0_4px_rgb(27_42_143/.14)]"
                    role="search"
                    toolname="search_products"
                    tooldescription="{{ trans('shop::app.components.layouts.webmcp.search-products') }}"
                    toolautosubmit
                >
                    <label
                        for="organic-search"
                        class="sr-only"
                    >
                        @lang('shop::app.components.layouts.header.desktop.bottom.search')
                    </label>

                    <div class="relative min-w-0 flex-1">
                        <input
                            type="text"
                            id="organic-search"
                            name="query"
                            value="{{ request('query') }}"
                            toolparamdescription="{{ trans('shop::app.components.layouts.webmcp.search-products-query') }}"
                            class="block h-full w-full border-0 bg-transparent text-[15px] text-av-ink outline-hidden placeholder:text-av-muted ltr:pl-4 rtl:pr-4 {{ $hasImageSearch ? 'ltr:pr-14 rtl:pl-14' : 'ltr:pr-4 rtl:pl-4' }}"
                            minlength="{{ $minQueryLength }}"
                            maxlength="{{ $maxQueryLength }}"
                            placeholder="@lang('aquavault::app.header.bottom.search-placeholder')"
                            aria-label="@lang('shop::app.components.layouts.header.desktop.bottom.search-text')"
                            aria-required="true"
                            pattern="[^\\]+"
                            required
                        >

                        @if ($hasImageSearch)
                            <div class="text-av-muted">
                                @include('shop::search.images.index')
                            </div>
                        @endif
                    </div>

                    <button
                        type="submit"
                        class="flex w-15 shrink-0 cursor-pointer items-center justify-center bg-av-brand text-white transition hover:bg-av-brand-dark"
                        aria-label="@lang('shop::app.components.layouts.header.desktop.bottom.submit')"
                    >
                        <span
                            class="icon-search text-2xl"
                            role="presentation"
                        ></span>
                    </button>
                </form>

                <x-shop::layouts.header.search-suggest />
            </div>

            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.search_bar.after') !!}

            <!-- Right Navigation Links -->
            <div class="flex shrink-0 items-center gap-x-6 ltr:ml-auto rtl:mr-auto max-[1100px]:gap-x-4">
                {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.compare.before') !!}

                <!-- Compare -->
                @if (core()->getConfigData('catalog.products.settings.compare_option'))
                    <a
                        href="{{ route('shop.compare.index') }}"
                        class="flex h-10 w-10 items-center justify-center rounded-full text-av-ink transition hover:bg-av-surface-3 hover:text-av-brand"
                        aria-label="@lang('shop::app.components.layouts.header.desktop.bottom.compare')"
                    >
                        <span
                            class="icon-compare text-2xl"
                            role="presentation"
                        ></span>
                    </a>
                @endif

                {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.compare.after') !!}

                {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.wishlist.before') !!}

                <!-- Wishlist -->
                @if (core()->getConfigData('customer.settings.wishlist.wishlist_option'))
                    <a
                        href="{{ route('shop.customers.account.wishlist.index') }}"
                        class="group flex items-center gap-2.5 text-av-ink"
                    >
                        <span
                            class="icon-heart text-[28px] transition group-hover:text-av-brand"
                            role="presentation"
                        ></span>

                        <span class="grid leading-tight max-1180:hidden">
                            <span class="text-sm font-semibold group-hover:text-av-brand">
                                @lang('aquavault::app.header.bottom.wishlist-title')
                            </span>

                            <span class="text-xs text-av-muted">
                                @lang('aquavault::app.header.bottom.wishlist-info')
                            </span>
                        </span>
                    </a>
                @endif

                {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.wishlist.after') !!}

                {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.profile.before') !!}

                <!-- user profile -->
                <x-shop::dropdown position="bottom-{{ core()->getCurrentLocale()->direction === 'ltr' ? 'right' : 'left' }}">
                    <x-slot:toggle>
                        <button
                            type="button"
                            class="group flex cursor-pointer items-center gap-2.5 text-av-ink ltr:text-left rtl:text-right"
                            aria-label="@lang('shop::app.components.layouts.header.desktop.bottom.profile')"
                        >
                            <span
                                class="icon-users text-[28px] transition group-hover:text-av-brand"
                                role="presentation"
                            ></span>

                            <span class="grid leading-tight max-1180:hidden">
                                @guest('customer')
                                    <span class="text-sm font-semibold group-hover:text-av-brand">
                                        @lang('aquavault::app.header.bottom.account-title')
                                    </span>

                                    <span class="text-xs text-av-muted">
                                        @lang('aquavault::app.header.bottom.account-info')
                                    </span>
                                @endguest

                                @auth('customer')
                                    <span
                                        class="max-w-30 truncate text-sm font-semibold group-hover:text-av-brand"
                                        v-pre
                                    >
                                        {{ trans('aquavault::app.header.bottom.account-greeting', ['name' => auth()->guard('customer')->user()->first_name]) }}
                                    </span>

                                    <span class="text-xs text-av-muted">
                                        @lang('aquavault::app.header.bottom.account-info-signed-in')
                                    </span>
                                @endauth
                            </span>
                        </button>
                    </x-slot>

                    <!-- Guest Dropdown -->
                    @guest('customer')
                        <x-slot:content>
                            <div class="grid gap-2.5">
                                <p class="text-xl font-bold">
                                    @lang('shop::app.components.layouts.header.desktop.bottom.welcome-guest')
                                </p>

                                <p class="text-sm">
                                    @lang('shop::app.components.layouts.header.desktop.bottom.dropdown-text')
                                </p>
                            </div>

                            <p class="w-full mt-3 border border-zinc-200"></p>

                            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.customers_action.before') !!}

                            <div class="flex gap-4 mt-6">
                                {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.sign_in_button.before') !!}

                                <a
                                    href="{{ route('shop.customer.session.create') }}"
                                    class="block m-0 mx-auto text-base text-center primary-button w-max rounded-2xl px-7 max-md:rounded-lg ltr:ml-0 rtl:mr-0"
                                >
                                    @lang('shop::app.components.layouts.header.desktop.bottom.sign-in')
                                </a>

                                <a
                                    href="{{ route('shop.customers.register.index') }}"
                                    class="block m-0 mx-auto text-base text-center border-2 secondary-button w-max rounded-2xl px-7 max-md:rounded-lg max-md:py-3 ltr:ml-0 rtl:mr-0"
                                >
                                    @lang('shop::app.components.layouts.header.desktop.bottom.sign-up')
                                </a>

                                {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.sign_up_button.after') !!}
                            </div>

                            @if (core()->getConfigData('sales.eu_withdrawal.general.enabled', core()->getCurrentChannelCode()))
                                <a
                                    href="{{ route('shop.eu_withdrawal.guest.lookup') }}"
                                    class="mt-4 inline-flex items-center gap-1.5 text-xs font-medium text-navyBlue hover:underline"
                                >
                                    @lang('shop::app.eu-withdrawal.guest-dropdown.link')
                                </a>
                            @endif

                            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.customers_action.after') !!}
                        </x-slot>
                    @endguest

                    <!-- Customers Dropdown -->
                    @auth('customer')
                        <x-slot:content class="p-0!">
                            <div class="grid gap-2.5 p-5 pb-0">
                                <p
                                    class="truncate text-xl font-bold [contain:inline-size]"
                                    v-pre
                                >
                                    @lang('shop::app.components.layouts.header.desktop.bottom.welcome')’
                                    {{ auth()->guard('customer')->user()->first_name }}
                                </p>

                                <p class="text-sm">
                                    @lang('shop::app.components.layouts.header.desktop.bottom.dropdown-text')
                                </p>
                            </div>

                            <p class="w-full mt-3 border border-zinc-200"></p>

                            <div class="mt-2.5 grid gap-1 pb-2.5">
                                {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.profile_dropdown.links.before') !!}

                                <a
                                    class="px-5 py-2 text-base cursor-pointer hover:bg-gray-100"
                                    href="{{ route('shop.customers.account.profile.index') }}"
                                >
                                    @lang('shop::app.components.layouts.header.desktop.bottom.profile')
                                </a>

                                <a
                                    class="px-5 py-2 text-base cursor-pointer hover:bg-gray-100"
                                    href="{{ route('shop.customers.account.orders.index') }}"
                                >
                                    @lang('shop::app.components.layouts.header.desktop.bottom.orders')
                                </a>

                                @if (core()->getConfigData('customer.settings.wishlist.wishlist_option'))
                                    <a
                                        class="px-5 py-2 text-base cursor-pointer hover:bg-gray-100"
                                        href="{{ route('shop.customers.account.wishlist.index') }}"
                                    >
                                        @lang('shop::app.components.layouts.header.desktop.bottom.wishlist')
                                    </a>
                                @endif

                                <!--Customers logout-->
                                @auth('customer')
                                    <x-shop::form
                                        method="DELETE"
                                        action="{{ route('shop.customer.session.destroy') }}"
                                        id="customerLogout"
                                    />

                                    <a
                                        class="px-5 py-2 text-base cursor-pointer hover:bg-gray-100"
                                        href="{{ route('shop.customer.session.destroy') }}"
                                        onclick="event.preventDefault(); document.getElementById('customerLogout').submit();"
                                    >
                                        @lang('shop::app.components.layouts.header.desktop.bottom.logout')
                                    </a>
                                @endauth

                                {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.profile_dropdown.links.after') !!}
                            </div>
                        </x-slot>
                    @endauth
                </x-shop::dropdown>

                {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.profile.after') !!}

                {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.mini_cart.before') !!}

                <!-- Mini cart -->
                @if (core()->getConfigData('sales.checkout.shopping_cart.cart_page'))
                    @include('shop::checkout.cart.mini-cart')
                @endif

                {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.mini_cart.after') !!}
            </div>
        </div>
    </div>

    <!-- Category Strip -->
    <nav
        class="bg-av-brand text-white"
        aria-label="@lang('shop::app.components.layouts.header.desktop.bottom.categories')"
    >
        <div class="container">
            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.category.before') !!}

            <v-desktop-category>
                <div class="flex h-12 items-center gap-6">
                    <span
                        class="shimmer h-4 w-24 rounded-sm opacity-30"
                        role="presentation"
                    ></span>

                    <span
                        class="shimmer h-4 w-24 rounded-sm opacity-30"
                        role="presentation"
                    ></span>

                    <span
                        class="shimmer h-4 w-24 rounded-sm opacity-30"
                        role="presentation"
                    ></span>
                </div>
            </v-desktop-category>

            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.category.after') !!}
        </div>
    </nav>
</div>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-desktop-category-template"
    >
        <!-- Loading State -->
        <div
            class="flex h-12 items-center gap-6"
            v-if="isLoading"
        >
            <span
                class="h-4 w-24 rounded-sm shimmer opacity-30"
                role="presentation"
            ></span>

            <span
                class="h-4 w-24 rounded-sm shimmer opacity-30"
                role="presentation"
            ></span>

            <span
                class="h-4 w-24 rounded-sm shimmer opacity-30"
                role="presentation"
            ></span>
        </div>

        <!-- Default category layout -->
        <div
            class="flex items-center"
            v-else-if="'{{ core()->getConfigData('general.design.categories.category_view') }}' !== 'sidebar'"
        >
            <a
                href="{{ route('shop.search.index') }}"
                class="flex h-12 items-center gap-2 px-3.5 text-sm font-semibold text-white transition hover:bg-av-brand-dark ltr:-ml-3.5 rtl:-mr-3.5 focus-visible:-outline-offset-4 focus-visible:outline-white"
            >
                <span
                    class="icon-grid-view text-xl"
                    role="presentation"
                ></span>

                @lang('aquavault::app.header.bottom.shop-all')
            </a>

            <div
                class="group relative flex h-12 items-center transition hover:bg-av-brand-dark focus-within:bg-av-brand-dark"
                v-for="category in categories"
            >
                <span>
                    <a
                        class="block max-w-60 truncate px-3.5 text-sm font-semibold text-white focus-visible:-outline-offset-4 focus-visible:outline-white"
                        :href="category.url"
                        :title="category.name"
                    >
                        @{{ category.name }}
                    </a>
                </span>

                <div
                    class="pointer-events-none absolute top-12 z-1 max-h-145 w-max max-w-315 translate-y-1 overflow-auto overflow-x-auto border border-b-0 border-l-0 border-r-0 border-t border-av-line bg-white p-8 opacity-0 rounded-b-2xl shadow-[0_18px_40px_-12px_rgba(20,18,58,.25)] transition duration-300 ease-out group-hover:pointer-events-auto group-hover:translate-y-0 group-hover:opacity-100 group-hover:duration-200 group-hover:ease-in group-focus-within:pointer-events-auto group-focus-within:translate-y-0 group-focus-within:opacity-100 ltr:-left-9 rtl:-right-9"
                    data-mega-menu-dropdown
                    v-if="category.children && category.children.length"
                >
                    <div class="flex justify-between gap-x-17.5">
                        <div
                            class="grid w-full min-w-max max-w-37.5 flex-auto grid-cols-[1fr] content-start gap-5"
                            v-for="pairCategoryChildren in pairCategoryChildren(category)"
                        >
                            <template v-for="secondLevelCategory in pairCategoryChildren">
                                <p class="line-clamp-2 max-w-60 font-semibold text-av-ink wrap-anywhere hover:text-av-primary">
                                    <a
                                        :href="secondLevelCategory.url"
                                        :title="secondLevelCategory.name"
                                    >
                                        @{{ secondLevelCategory.name }}
                                    </a>
                                </p>

                                <ul
                                    class="grid grid-cols-[1fr] gap-3"
                                    v-if="secondLevelCategory.children && secondLevelCategory.children.length"
                                >
                                    <li
                                        class="line-clamp-2 max-w-60 text-sm font-medium text-av-muted wrap-anywhere hover:text-av-primary"
                                        v-for="thirdLevelCategory in secondLevelCategory.children"
                                    >
                                        <a
                                            :href="thirdLevelCategory.url"
                                            :title="thirdLevelCategory.name"
                                        >
                                            @{{ thirdLevelCategory.name }}
                                        </a>
                                    </li>
                                </ul>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar category layout -->
        <div v-else>
            <!-- Categories Navigation -->
            <div class="flex items-center">
                <!-- "All" button for opening the category drawer -->
                <button
                    type="button"
                    class="flex h-12 cursor-pointer items-center gap-2 px-3.5 text-sm font-semibold text-white transition hover:bg-av-brand-dark ltr:-ml-3.5 rtl:-mr-3.5 focus-visible:-outline-offset-4 focus-visible:outline-white"
                    @click="toggleCategoryDrawer"
                >
                    <span
                        class="icon-grid-view text-xl"
                        role="presentation"
                    ></span>

                    @lang('aquavault::app.header.bottom.shop-all')
                </button>

                <!-- Show only first 4 categories in main navigation -->
                <div
                    class="group relative flex h-12 items-center transition hover:bg-av-brand-dark focus-within:bg-av-brand-dark"
                    v-for="category in categories.slice(0, 8)"
                >
                    <span>
                        <a
                            class="block max-w-60 truncate px-3.5 text-sm font-semibold text-white focus-visible:-outline-offset-4 focus-visible:outline-white"
                            :href="category.url"
                            :title="category.name"
                        >
                            @{{ category.name }}
                        </a>
                    </span>

                    <!-- Dropdown for each category -->
                    <div
                        class="pointer-events-none absolute top-12 z-1 max-h-145 w-max max-w-315 translate-y-1 overflow-auto overflow-x-auto border border-b-0 border-l-0 border-r-0 border-t border-av-line bg-white p-8 opacity-0 rounded-b-2xl shadow-[0_18px_40px_-12px_rgba(20,18,58,.25)] transition duration-300 ease-out group-hover:pointer-events-auto group-hover:translate-y-0 group-hover:opacity-100 group-hover:duration-200 group-hover:ease-in group-focus-within:pointer-events-auto group-focus-within:translate-y-0 group-focus-within:opacity-100 ltr:-left-9 rtl:-right-9 flex justify-between gap-x-17.5"
                        data-mega-menu-dropdown
                        v-if="category.children && category.children.length"
                    >
                        <div
                            class="grid w-full min-w-max max-w-37.5 flex-auto grid-cols-[1fr] content-start gap-5"
                            v-for="pairCategoryChildren in pairCategoryChildren(category)"
                        >
                            <template v-for="secondLevelCategory in pairCategoryChildren">
                                <p class="line-clamp-2 max-w-60 font-semibold text-av-ink wrap-anywhere hover:text-av-primary">
                                    <a
                                        :href="secondLevelCategory.url"
                                        :title="secondLevelCategory.name"
                                    >
                                        @{{ secondLevelCategory.name }}
                                    </a>
                                </p>

                                <ul
                                    class="grid grid-cols-[1fr] gap-3"
                                    v-if="secondLevelCategory.children && secondLevelCategory.children.length"
                                >
                                    <li
                                        class="line-clamp-2 max-w-60 text-sm font-medium text-av-muted wrap-anywhere hover:text-av-primary"
                                        v-for="thirdLevelCategory in secondLevelCategory.children"
                                    >
                                        <a
                                            :href="thirdLevelCategory.url"
                                            :title="thirdLevelCategory.name"
                                        >
                                            @{{ thirdLevelCategory.name }}
                                        </a>
                                    </li>
                                </ul>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bagisto Drawer Integration -->
            <x-shop::drawer
                position="left"
                width="400px"
                ::is-active="isDrawerActive"
                @toggle="onDrawerToggle"
                @close="onDrawerClose"
            >
                <x-slot:toggle></x-slot>

                <x-slot:header class="border-b border-gray-200 text-av-ink">
                    <div class="flex items-center justify-between w-full">
                        <p class="text-xl font-medium">
                            @lang('shop::app.components.layouts.header.desktop.bottom.categories')
                        </p>
                    </div>
                </x-slot>

                <x-slot:content class="px-0! text-av-ink">
                    <!-- Wrapper with transition effects -->
                    <div class="relative h-full overflow-hidden">
                        <!-- Sliding container -->
                        <div
                            class="flex h-full transition-transform duration-300"
                            :class="{
                                'ltr:translate-x-0 rtl:translate-x-0': currentViewLevel !== 'third',
                                'ltr:-translate-x-full rtl:translate-x-full': currentViewLevel === 'third'
                            }"
                        >
                            <!-- First level view -->
                            <div class="h-[calc(100vh-74px)] w-full shrink-0 overflow-auto">
                                <div class="py-4">
                                    <div
                                        v-for="category in categories"
                                        :key="category.id"
                                        :class="{'mb-2': category.children && category.children.length}"
                                    >
                                        <div class="flex items-center justify-between px-6 py-2 transition-colors duration-200 cursor-pointer hover:bg-gray-100">
                                            <a
                                                class="line-clamp-2 min-w-0 text-base font-medium text-black wrap-anywhere"
                                                :href="category.url"
                                                :title="category.name"
                                            >
                                                @{{ category.name }}
                                            </a>
                                        </div>

                                        <!-- Second Level Categories -->
                                        <div v-if="category.children && category.children.length" >
                                            <div
                                                v-for="secondLevelCategory in category.children"
                                                :key="secondLevelCategory.id"
                                            >
                                                <div
                                                    class="flex items-center justify-between px-6 py-2 transition-colors duration-200 cursor-pointer hover:bg-gray-100"
                                                    @click="showThirdLevel(secondLevelCategory, category, $event)"
                                                >
                                                    <a
                                                        class="line-clamp-2 min-w-0 text-sm font-normal wrap-anywhere"
                                                        :href="secondLevelCategory.url"
                                                        :title="secondLevelCategory.name"
                                                    >
                                                        @{{ secondLevelCategory.name }}
                                                    </a>

                                                    <span
                                                        v-if="secondLevelCategory.children && secondLevelCategory.children.length"
                                                        class="icon-arrow-right rtl:icon-arrow-left"
                                                    ></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Third level view -->
                            <div
                                class="shrink-0 w-full h-full"
                                v-if="currentViewLevel === 'third'"
                            >
                                <div class="px-6 py-4 border-b border-gray-200">
                                    <button
                                        @click="goBackToMainView"
                                        class="flex items-center justify-center gap-2 focus:outline-hidden"
                                        aria-label="Go back"
                                    >
                                        <span class="text-lg icon-arrow-left rtl:icon-arrow-right"></span>

                                        <p class="text-base font-medium text-black">
                                            @lang('shop::app.components.layouts.header.desktop.bottom.back-button')
                                        </p>
                                    </button>
                                </div>

                                <!-- Third Level Content -->
                                <div class="py-4">
                                    <div
                                        v-for="thirdLevelCategory in currentSecondLevelCategory?.children"
                                        :key="thirdLevelCategory.id"
                                        class="mb-2"
                                    >
                                        <a
                                            class="line-clamp-2 px-6 py-2 text-sm transition-colors duration-200 wrap-anywhere hover:bg-gray-100"
                                            :href="thirdLevelCategory.url"
                                            :title="thirdLevelCategory.name"
                                        >
                                            @{{ thirdLevelCategory.name }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </x-slot>
            </x-shop::drawer>
        </div>
    </script>

    <script type="module">
        app.component('v-desktop-category', {
            template: '#v-desktop-category-template',

            data() {
                return {
                    isLoading: true,
                    categories: [],
                    isDrawerActive: false,
                    currentViewLevel: 'main',
                    currentSecondLevelCategory: null,
                    currentParentCategory: null
                }
            },

            computed: {
                /**
                 * The key the category tree is kept under in the browser, one per channel and locale.
                 */
                categoriesStorageKey() {
                    return "categories:{{ core()->getCurrentChannelCode() }}:{{ app()->getLocale() }}";
                },
            },

            mounted() {
                this.initCategories();

                window.addEventListener('resize', this.positionMegaMenus);
            },

            beforeUnmount() {
                window.removeEventListener('resize', this.positionMegaMenus);
            },

            methods: {
                /**
                 * Show the category tree kept in the browser for this channel and locale, or fetch it when there is none.
                 */
                initCategories() {
                    try {
                        const stored = localStorage.getItem(this.categoriesStorageKey);

                        if (stored) {
                            this.categories = JSON.parse(stored);
                            this.isLoading = false;

                            this.$nextTick(this.positionMegaMenus);

                            return;
                        }
                    } catch (e) {}

                    this.getCategories();
                },

                /**
                 * Fetch the category tree and keep it in the browser for this channel and locale.
                 */
                getCategories() {
                    this.$axios.get("{{ route('shop.api.categories.tree') }}")
                        .then(response => {
                            this.isLoading = false;
                            this.categories = response.data.data;
                            localStorage.setItem(this.categoriesStorageKey, JSON.stringify(this.categories));

                            this.$nextTick(this.positionMegaMenus);
                        })
                        .catch(error => {
                            console.log(error);
                        });
                },

                /**
                 * Split a category's children into pairs, one pair to each column of its mega menu.
                 */
                pairCategoryChildren(category) {
                    if (! category.children) {
                        return [];
                    }

                    return category.children.reduce((result, value, index, array) => {
                        if (index % 2 === 0) {
                            result.push(array.slice(index, index + 2));
                        }

                        return result;
                    }, []);
                },

                /**
                 * Open or close the category drawer, starting from the top level when it opens.
                 */
                toggleCategoryDrawer() {
                    this.isDrawerActive = ! this.isDrawerActive;

                    if (this.isDrawerActive) {
                        this.currentViewLevel = 'main';
                    }
                },

                /**
                 * Keep the drawer's state in step with the drawer component.
                 */
                onDrawerToggle(event) {
                    this.isDrawerActive = event.isActive;
                },

                /**
                 * Mark the category drawer closed.
                 */
                onDrawerClose(event) {
                    this.isDrawerActive = false;
                },

                /**
                 * Show the children of a second-level category that has some, instead of following its link.
                 */
                showThirdLevel(secondLevelCategory, parentCategory, event) {
                    if (secondLevelCategory.children && secondLevelCategory.children.length) {
                        this.currentSecondLevelCategory = secondLevelCategory;
                        this.currentParentCategory = parentCategory;
                        this.currentViewLevel = 'third';

                        if (event) {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                    }
                },

                /**
                 * Go back to the top level of the category drawer.
                 */
                goBackToMainView() {
                    this.currentViewLevel = 'main';
                },

                /**
                 * Keep each mega menu inside the viewport, moving it back by as much as it spills off either edge.
                 */
                positionMegaMenus() {
                    const MARGIN = 12;
                    const viewport = document.documentElement.clientWidth;

                    (this.$el.querySelectorAll?.('[data-mega-menu-dropdown]') ?? []).forEach(dropdown => {
                        const edge = getComputedStyle(dropdown).direction === 'rtl' ? 'right' : 'left';

                        dropdown.style.left = dropdown.style.right = '';
                        dropdown.style.maxWidth = Math.min(1260, viewport - 2 * MARGIN) + 'px';

                        const rect = dropdown.getBoundingClientRect();

                        const overflow = Math.max(0, rect.right - (viewport - MARGIN)) - Math.max(0, MARGIN - rect.left);

                        if (overflow) {
                            const base = parseFloat(getComputedStyle(dropdown)[edge]) || 0;

                            dropdown.style[edge] = base + (edge === 'left' ? -overflow : overflow) + 'px';
                        }
                    });
                }
            },
        });
    </script>
@endPushOnce

{!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.after') !!}
