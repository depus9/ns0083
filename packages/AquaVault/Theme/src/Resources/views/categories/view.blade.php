@php
    $parentCategory = $category->parent;

    $crumbs = [['title' => trans('aquavault::app.listing.home'), 'url' => route('shop.home.index')]];

    if (
        $parentCategory
        && $parentCategory->parent_id
    ) {
        $crumbs[] = ['title' => $parentCategory->name, 'url' => $parentCategory->url];
    }

    $crumbs[] = ['title' => $category->name, 'url' => null];
@endphp

<!-- SEO Meta Content -->
@push('meta')
    <meta
        name="description"
        content="{{ trim($category->meta_description) != "" ? $category->meta_description : \Illuminate\Support\Str::limit(strip_tags($category->description), 120, '') }}"
    />

    <meta
        name="keywords"
        content="{{ $category->meta_keywords }}"
    />

    @if (core()->getConfigData('catalog.rich_snippets.categories.enable'))
        <script type="application/ld+json">
            {!! app(\Webkul\Product\Helpers\SEO::class)->getCategoryJsonLd($category) !!}
        </script>
    @endif
@endPush

<x-shop::layouts>
    <!-- Page Title -->
    <x-slot:title>
        {{ trim($category->meta_title) != "" ? $category->meta_title : $category->name }}
    </x-slot>

    @include('shop::categories.partials.banner', ['crumbs' => $crumbs])

    {!! view_render_event('bagisto.shop.categories.view.banner_path.before') !!}

    <!-- Hero Image -->
    @if ($category->banner_path)
        <div class="container mt-5">
            <x-shop::media.images.lazy
                class="aspect-4/1 max-h-full max-w-full rounded-2xl"
                src="{{ $category->banner_url }}"
                alt="{{ $category->banner_alt ?: $category->name }}"
                width="1320"
                height="300"
            />
        </div>
    @endif

    {!! view_render_event('bagisto.shop.categories.view.banner_path.after') !!}

    @if (in_array($category->display_mode, [null, 'products_only', 'products_and_description']))
        <!-- Category Vue Component -->
        <v-category>
            <!-- Category Shimmer Effect -->
            <x-shop::shimmer.categories.view />
        </v-category>
    @endif

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-category-template"
        >
            @include('shop::categories.partials.listing', ['firesCategoryEvents' => true])
        </script>

        <script type="module">
            app.component('v-category', {
                template: '#v-category-template',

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
                        return Object.keys(this.filters.filter).length > 0;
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
                     * Fetch the first page of the category's products for the current filters.
                     */
                    getProducts() {
                        this.isDrawerActive = {
                            toolbar: false,

                            filter: false,
                        };

                        document.body.style.overflow ='scroll';

                        this.isLoading = true;

                        const requestedQuery = this.queryString;

                        this.$axios.get("{{ route('shop.api.products.index', ['category_id' => $category->id]) }}", {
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
