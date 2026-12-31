@php
    $searchTitle = $suggestion ?? $query;

    $title = $searchTitle ? trans('aquavault::app.listing.search-title', ['query' => $searchTitle]) : trans('aquavault::app.listing.search-title-empty');

    $searchInstead = $suggestion ? $query : null;
@endphp

<!-- SEO Meta Content -->
@push('meta')
    <meta
        name="description"
        content="{{ $title }}"
    />

    <meta
        name="keywords"
        content="{{ $title }}"
    />
@endPush

<x-shop::layouts :has-feature="false">
    <!-- Page Title -->
    <x-slot:title>
        {{ $title }}
    </x-slot>

    @include('shop::categories.partials.page-header', [
        'title'  => $title,
        'crumbs' => [
            ['title' => trans('aquavault::app.listing.home'), 'url' => route('shop.home.index')],
            ['title' => trans('aquavault::app.listing.search'), 'url' => null],
        ],
    ])

    <div class="mx-auto max-w-[1400px] px-12 max-lg:px-5">
        @if (request()->has('image-search'))
            @include('shop::search.images.results')
        @endif

        @if ($searchInstead)
            <form
                action="{{ route('shop.search.index', ['suggest' => false]) }}"
                class="mt-2 flex items-center"
                role="search"
            >
                <input
                    type="hidden"
                    name="query"
                    value="{{ $searchInstead }}"
                >

                <input
                    type="hidden"
                    name="suggest"
                    value="0"
                >

                <p
                    class="text-sm text-av-muted"
                    v-pre
                >
                    {{ trans('shop::app.search.suggest') }}

                    <button
                        type="submit"
                        class="cursor-pointer font-semibold text-av-primary hover:underline"
                        aria-label="{{ trans('shop::app.components.layouts.header.desktop.bottom.submit') }}"
                    >
                        {{ $searchInstead }}
                    </button>
                </p>
            </form>
        @endif
    </div>

    <!-- Product Listing -->
    <v-search>
        <div class="min-h-svh"></div>
    </v-search>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-search-template"
        >
            @include('shop::categories.partials.listing', ['showsBrowseAll' => filled($query)])
        </script>

        <script type="module">
            app.component('v-search', {
                template: '#v-search-template',

                data() {
                    return {
                        isMobile: window.innerWidth < 1024,

                        isLoading: true,

                        filters: {
                            toolbar: {
                                default: {},

                                applied: {},
                            },

                            filter: {},
                        },

                        products: [],

                        links: {},

                        meta: {},

                        loader: false,

                        onlySuitable: false,

                        hasPlants: false,

                        needOptions: @json(app(\AquaVault\Aquascape\Support\PlantFacts::class)->needOptions()),

                        texts: {
                            count: @json(trans('aquascape::app.listing.count')),

                            countOne: @json(trans('aquascape::app.listing.count-one')),

                            show: @json(trans('aquascape::app.listing.show')),

                            showOne: @json(trans('aquascape::app.listing.show-one')),

                            seen: @json(trans('aquascape::app.listing.seen')),
                        },
                    }
                },

                computed: {
                    /**
                     * The filters and toolbar choices sent with the product request.
                     */
                    queryParams() {
                        let queryParams = Object.assign({}, this.filters.filter, this.filters.toolbar.applied);

                        return this.removeJsonEmptyValues(queryParams);
                    },

                    /**
                     * The query parameters as they appear in the address bar.
                     */
                    queryString() {
                        return this.jsonToQueryString(this.queryParams);
                    },

                    /**
                     * The options that suit the shopper's tank, sent with the request while only those are wanted.
                     */
                    suitableParams() {
                        if (! this.onlySuitable) {
                            return {};
                        }

                        const suits = (option, code) => this.$tank.verdict({
                            light_level: { rank: code === 'light_level' ? option.rank : 0 },
                            co2_need: { rank: code === 'co2_need' ? option.rank : 0 },
                        });

                        return Object.fromEntries(Object.entries(this.needOptions)
                            .filter(([code]) => ! this.queryParams[code])
                            .map(([code, options]) => [code, options
                                .filter((option) => ['suits', 'helps'].includes(suits(option, code)))
                                .map((option) => option.id)
                                .join(',')]));
                    },

                    /**
                     * Everything that decides which products come back, as one comparable value.
                     */
                    requestKey() {
                        return JSON.stringify({ ...this.queryParams, ...this.suitableParams });
                    },

                    /**
                     * Whether to ask about the shopper's tank, which only matters where there are plants.
                     */
                    showsTank() {
                        return this.hasPlants || this.onlySuitable;
                    },

                    /**
                     * How many products match.
                     */
                    countText() {
                        return this.withTotal(this.texts.count, this.texts.countOne);
                    },

                    /**
                     * The label of the button that closes the phone filters.
                     */
                    showLabel() {
                        return this.withTotal(this.texts.show, this.texts.showOne);
                    },

                    /**
                     * How many of the matching products are on the page.
                     */
                    seenText() {
                        return this.texts.seen
                            .replace(':count', this.products.length)
                            .replace(':total', this.meta.total ?? this.products.length);
                    },

                    /**
                     * How many filters are in use, leaving the search words out.
                     */
                    appliedFilterCount() {
                        return Object.keys(this.filters.filter).filter((key) => key !== 'query').length;
                    },

                    /**
                     * Whether any filter narrows the listing.
                     */
                    hasAppliedFilters() {
                        return this.appliedFilterCount > 0;
                    },
                },

                watch: {
                    requestKey: {
                        immediate: true,

                        handler() {
                            this.getProducts();
                        },
                    },

                    queryString() {
                        window.history.pushState({}, '', '?' + this.queryString);
                    },
                },

                methods: {
                    /**
                     * Take the filters or toolbar choices a child component reports.
                     */
                    setFilters(type, filters) {
                        this.filters[type] = filters;
                    },

                    /**
                     * Drop every filter or toolbar choice of one kind.
                     */
                    clearFilters(type, filters) {
                        this.filters[type] = {};
                    },

                    /**
                     * Put the number of matches into a text, in the singular for one.
                     */
                    withTotal(text, textForOne) {
                        const total = this.meta.total ?? this.products.length;

                        return total === 1 ? textForOne : text.replace(':total', total);
                    },

                    /**
                     * Ask the filter sidebar to clear every filter it applied.
                     */
                    resetFilters() {
                        this.$emitter.emit('reset-listing-filters');
                    },

                    /**
                     * Fetch the first page of products for the current filters.
                     */
                    getProducts() {
                        this.isLoading = true;

                        const requestedKey = this.requestKey;

                        this.$axios.get(("{{ route('shop.api.products.index') }}"), {
                            params: { ...this.queryParams, ...this.suitableParams },
                        })
                            .then(response => {
                                if (requestedKey !== this.requestKey) {
                                    return;
                                }

                                this.isLoading = false;

                                this.products = response.data.data;

                                this.hasPlants ||= this.products.some((product) => product.facts?.needs?.light_level);

                                this.links = response.data.links;

                                this.meta = response.data.meta;
                            }).catch(error => {
                                console.log(error);
                            });
                    },

                    /**
                     * Append the next page of products to the listing.
                     */
                    loadMoreProducts() {
                        if (! this.links.next) {
                            return;
                        }

                        this.loader = true;

                        const requestedKey = this.requestKey;

                        this.$axios.get(this.links.next)
                            .then(response => {
                                if (requestedKey !== this.requestKey) {
                                    return;
                                }

                                this.loader = false;

                                this.products = [...this.products, ...response.data.data];

                                this.links = response.data.links;

                                this.meta = response.data.meta;
                            }).catch(error => {
                                this.loader = false;

                                console.log(error);
                            });
                    },

                    /**
                     * Drop empty parameters and join list values with commas.
                     */
                    removeJsonEmptyValues(params) {
                        Object.keys(params).forEach(function (key) {
                            if ((! params[key] && params[key] !== undefined)) {
                                delete params[key];
                            }

                            if (Array.isArray(params[key])) {
                                params[key] = params[key].join(',');
                            }
                        });

                        return params;
                    },

                    /**
                     * Build a query string from the parameters.
                     */
                    jsonToQueryString(params) {
                        let parameters = new URLSearchParams();

                        for (const key in params) {
                            parameters.append(key, params[key]);
                        }

                        return parameters.toString();
                    }
                },
            });
        </script>
    @endPushOnce
</x-shop::layouts>
