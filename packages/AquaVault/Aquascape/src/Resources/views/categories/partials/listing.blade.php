@php
    $firesCategoryEvents ??= false;

    $showsBrowseAll ??= true;
@endphp

<div class="mx-auto max-w-[1400px] px-12 pb-10 max-lg:px-5">
    @include('aquascape::components.tank.bar')

    <!-- Count, Filters And Sort -->
    <div class="aq-listing-bar mt-7 flex min-h-11 items-center justify-between gap-3 max-lg:-mx-5 max-lg:mt-3 max-lg:bg-av-bg max-lg:px-5 max-lg:py-2.5">
        <p
            class="text-base text-av-muted max-lg:sr-only"
            aria-live="polite"
        >
            @{{ isLoading ? '&nbsp;' : countText }}
        </p>

        <button
            type="button"
            class="aq-link mr-auto ml-3 cursor-pointer text-base max-lg:hidden"
            v-if="hasAppliedFilters"
            @click="resetFilters"
        >
            @lang('aquascape::app.listing.clear')
        </button>

        <button
            type="button"
            class="aq-chip border-av-brand text-base! font-bold! lg:hidden"
            v-if="isMobile"
            @click="$refs.filterSheet.showModal()"
        >
            @lang('aquascape::app.listing.filters')

            <span
                class="ml-1.5"
                v-if="hasAppliedFilters"
            >
                (@{{ appliedFilterCount }})
            </span>
        </button>

        <div class="max-lg:order-2">
            @include('shop::categories.toolbar')
        </div>
    </div>

    <div class="mt-6 flex items-start gap-10 max-lg:mt-3">
        @include('shop::categories.filters')

        <div class="min-w-0 flex-1">
            @if ($firesCategoryEvents)
                {!! view_render_event('bagisto.shop.categories.view.grid.product_card.before') !!}
            @endif

            <!-- Products -->
            <div
                class="grid grid-cols-3 gap-x-6 gap-y-10 transition-opacity max-xl:gap-x-4 max-md:grid-cols-2 max-md:gap-x-3.5 max-md:gap-y-7"
                :class="{ 'opacity-50': isLoading }"
                v-if="products.length"
            >
                <x-shop::products.card
                    ::mode="'grid'"
                    v-for="(product, index) in products"
                    ::key="product.id"
                    ::style="{ '--aq-order': index % 3 }"
                />
            </div>

            <div
                class="grid grid-cols-3 gap-6 max-md:grid-cols-2 max-md:gap-3.5"
                v-else-if="isLoading"
            >
                <span
                    class="shimmer aspect-[4/5] rounded-[24px]"
                    v-for="card in 6"
                ></span>
            </div>

            <!-- Nothing Found -->
            <div
                class="rounded-[28px] bg-av-surface-2 px-8 py-16 text-center"
                v-else
            >
                <h2 class="font-dmserif text-3xl text-av-brand">@lang('aquascape::app.listing.none-title')</h2>

                <p class="mx-auto mt-2 max-w-100 text-lg text-av-muted">
                    <span v-if="onlySuitable">@lang('aquascape::app.listing.none-suit')</span>

                    <span v-else-if="hasAppliedFilters">@lang('aquascape::app.listing.none-text')</span>
                </p>

                <button
                    type="button"
                    class="aq-button mt-6"
                    v-if="onlySuitable"
                    @click="onlySuitable = false"
                >
                    @lang('aquascape::app.listing.show-all')
                </button>

                <button
                    type="button"
                    class="aq-button mt-6"
                    v-else-if="hasAppliedFilters"
                    @click="resetFilters"
                >
                    @lang('aquascape::app.listing.clear')
                </button>

                @if ($showsBrowseAll)
                    <a
                        href="{{ route('shop.search.index') }}"
                        class="aq-button mt-6"
                        v-else
                    >
                        @lang('aquascape::app.nav.shop-all')
                    </a>
                @endif
            </div>

            @if ($firesCategoryEvents)
                {!! view_render_event('bagisto.shop.categories.view.grid.product_card.after') !!}

                {!! view_render_event('bagisto.shop.categories.view.load_more_button.before') !!}
            @endif

            <!-- Show More -->
            <div
                class="mt-12 text-center"
                v-if="links.next"
            >
                <p class="mb-3 text-base text-av-muted">@{{ seenText }}</p>

                <button
                    type="button"
                    class="aq-button-light min-w-52"
                    :disabled="loader"
                    @click="loadMoreProducts"
                >
                    @lang('aquascape::app.listing.load-more')
                </button>
            </div>

            @if ($firesCategoryEvents)
                {!! view_render_event('bagisto.shop.categories.view.grid.load_more_button.after') !!}
            @endif
        </div>
    </div>
</div>
