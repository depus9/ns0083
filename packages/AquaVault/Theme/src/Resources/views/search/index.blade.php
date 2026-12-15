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

    <div class="container">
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
        <x-shop::shimmer.categories.view />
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
                        isMobile: window.innerWidth <= 767,

                        isLoading: true,

                        isDrawerActive: {
                            toolbar: false,

                            filter: false,
                        },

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

                        showingTemplate: @json(trans('aquavault::app.listing.toolbar.showing')),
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
                     * How many of the matching products are on the page.
                     */
                    showingText() {
                        return this.showingTemplate
                            .replace(':count', this.products.length)
                            .replace(':total', this.meta.total ?? this.products.length);
                    },

                    /**
                     * Whether any filter narrows the listing.
                     */
                    hasAppliedFilters() {
                        return Object.keys(this.filters.filter).some(key => key !== 'query');
                    },
                },

                watch: {
                    queryParams() {
                        this.getProducts();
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
                     * Ask the filter sidebar to clear every filter it applied.
                     */
                    resetFilters() {
                        this.$emitter.emit('reset-listing-filters');
                    },

                    /**
                     * Fetch the first page of products for the current filters.
                     */
                    getProducts() {
                        this.isDrawerActive = {
                            toolbar: false,

                            filter: false,
                        };

                        const requestedQuery = this.queryString;

                        this.$axios.get(("{{ route('shop.api.products.index') }}"), {
                            params: this.queryParams
                        })
                            .then(response => {
                                if (requestedQuery !== this.queryString) {
                                    return;
                                }

                                this.isLoading = false;

                                this.products = response.data.data;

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

                        const requestedQuery = this.queryString;

                        this.$axios.get(this.links.next)
                            .then(response => {
                                if (requestedQuery !== this.queryString) {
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
