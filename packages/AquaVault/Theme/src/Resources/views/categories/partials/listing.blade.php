@php
    $firesCategoryEvents ??= false;

    $showsBrowseAll ??= true;
@endphp

<div class="container pb-16 max-md:pb-24">
    <!-- Filters And Toolbar -->
    <div class="mt-6 flex items-start justify-between gap-4 max-md:mt-4">
        @include('shop::categories.filters')

        <div class="shrink-0 max-md:hidden">
            @include('shop::categories.toolbar')
        </div>
    </div>

    <div class="mt-5 max-md:mt-0">
        <!-- Product Listing Container -->
        <div class="min-w-0">
            <!-- Product Count -->
            <p
                class="text-sm text-av-muted"
                v-if="! isLoading"
                v-text="showingText"
            ></p>

            <p
                class="shimmer h-5 w-48 rounded-sm"
                v-else
            ></p>

            <!-- Product List Card Container -->
            <div
                class="mt-6 grid grid-cols-1 gap-5"
                v-if="(filters.toolbar.applied.mode ?? filters.toolbar.default.mode) === 'list'"
            >
                <!-- Product Card Shimmer Effect -->
                <template v-if="isLoading">
                    <x-shop::shimmer.products.cards.list count="12" />
                </template>

                @if ($firesCategoryEvents)
                    {!! view_render_event('bagisto.shop.categories.view.list.product_card.before') !!}
                @endif

                <!-- Product Card Listing -->
                <template v-else>
                    <template v-if="products.length">
                        <x-shop::products.card
                            ::mode="'list'"
                            v-for="product in products"
                        />
                    </template>

                    <template v-else>
                        @include('shop::categories.partials.empty')
                    </template>
                </template>

                @if ($firesCategoryEvents)
                    {!! view_render_event('bagisto.shop.categories.view.list.product_card.after') !!}
                @endif
            </div>

            <!-- Product Grid Card Container -->
            <div
                class="mt-6 max-md:mt-4"
                v-else
            >
                <!-- Product Card Shimmer Effect -->
                <template v-if="isLoading">
                    <div class="grid grid-cols-4 gap-5 max-xl:grid-cols-3 max-1060:grid-cols-2 max-md:gap-3">
                        <x-shop::shimmer.products.cards.grid count="12" />
                    </div>
                </template>

                @if ($firesCategoryEvents)
                    {!! view_render_event('bagisto.shop.categories.view.grid.product_card.before') !!}
                @endif

                <!-- Product Card Listing -->
                <template v-else>
                    <template v-if="products.length">
                        <div class="grid grid-cols-4 gap-5 max-xl:grid-cols-3 max-1060:grid-cols-2 max-md:gap-3">
                            <x-shop::products.card
                                ::mode="'grid'"
                                v-for="product in products"
                            />
                        </div>
                    </template>

                    <template v-else>
                        @include('shop::categories.partials.empty')
                    </template>
                </template>

                @if ($firesCategoryEvents)
                    {!! view_render_event('bagisto.shop.categories.view.grid.product_card.after') !!}
                @endif
            </div>

            @if ($firesCategoryEvents)
                {!! view_render_event('bagisto.shop.categories.view.load_more_button.before') !!}
            @endif

            <!-- Load More -->
            <div
                class="mt-10 flex flex-col items-center gap-3 max-sm:mt-6"
                v-if="links.next"
            >
                <p
                    class="text-sm text-av-muted"
                    v-text="showingText"
                ></p>

                <button
                    type="button"
                    class="inline-flex h-12 min-w-48 cursor-pointer items-center justify-center rounded-full border border-av-primary bg-white px-8 text-sm font-semibold text-av-primary transition hover:bg-av-primary-soft disabled:cursor-wait"
                    :disabled="loader"
                    @click="loadMoreProducts"
                >
                    <img
                        class="h-5 w-5 animate-spin"
                        src="{{ bagisto_asset('images/spinner.svg') }}"
                        alt="@lang('shop::app.categories.filters.search.loading')"
                        v-if="loader"
                    />

                    <template v-else>
                        @lang('shop::app.categories.view.load-more')
                    </template>
                </button>
            </div>

            @if ($firesCategoryEvents)
                {!! view_render_event('bagisto.shop.categories.view.grid.load_more_button.after') !!}
            @endif
        </div>
    </div>
</div>
