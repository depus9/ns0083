{!! view_render_event('bagisto.shop.categories.view.toolbar.before') !!}

<v-toolbar @filter-applied='setFilters("toolbar", $event)'></v-toolbar>

{!! view_render_event('bagisto.shop.categories.view.toolbar.after') !!}

@inject('toolbar' , \Webkul\Product\Helpers\Toolbar::class)

@pushOnce('scripts')
    <script
        type="text/x-template"
        id='v-toolbar-template'
    >
        <div>
            <!-- Desktop Toolbar -->
            <div class="flex items-center gap-5 max-md:hidden">
                {!! view_render_event('bagisto.shop.categories.toolbar.filter.before') !!}

                <!-- Product Sorting Filters -->
                <div class="flex items-center gap-2">
                    <span class="text-sm text-av-muted max-1180:hidden">
                        @lang('aquavault::app.listing.toolbar.sort-by')
                    </span>

                    <x-shop::dropdown
                        class="z-1"
                        position="bottom-right"
                    >
                        <x-slot:toggle>
                            <button
                                type="button"
                                class="flex h-10 min-w-44 cursor-pointer items-center justify-between gap-3 rounded-full border border-av-line bg-white px-4 text-sm font-semibold text-av-ink transition hover:border-av-primary"
                            >
                                @{{ sortLabel ?? "@lang('shop::app.products.sort-by.title')" }}

                                <span
                                    class="icon-arrow-down text-xl text-av-muted"
                                    role="presentation"
                                ></span>
                            </button>
                        </x-slot>

                        <x-slot:menu class="min-w-52">
                            <x-shop::dropdown.menu.item
                                v-for="(sort, key) in filters.available.sort"
                                ::class="{'bg-av-primary-soft font-semibold text-av-primary': sort.value == filters.applied.sort}"
                                @click="apply('sort', sort.value)"
                            >
                                @{{ sort.title }}
                            </x-shop::dropdown.menu.item>
                        </x-slot>
                    </x-shop::dropdown>
                </div>

                {!! view_render_event('bagisto.shop.categories.toolbar.filter.after') !!}

                {!! view_render_event('bagisto.shop.categories.toolbar.pagination.before') !!}

                <!-- Product Pagination Limit -->
                <div class="flex items-center gap-2">
                    <span class="text-sm text-av-muted max-1180:hidden">
                        @lang('aquavault::app.listing.toolbar.show')
                    </span>

                    <x-shop::dropdown position="bottom-right">
                        <x-slot:toggle>
                            <button
                                type="button"
                                class="flex h-10 min-w-18 cursor-pointer items-center justify-between gap-2 rounded-full border border-av-line bg-white px-4 text-sm font-semibold text-av-ink transition hover:border-av-primary"
                            >
                                @{{ filters.applied.limit ?? "@lang('shop::app.categories.toolbar.show')" }}

                                <span
                                    class="icon-arrow-down text-xl text-av-muted"
                                    role="presentation"
                                ></span>
                            </button>
                        </x-slot>

                        <x-slot:menu>
                            <x-shop::dropdown.menu.item
                                v-for="(limit, key) in filters.available.limit"
                                ::class="{'bg-av-primary-soft font-semibold text-av-primary': limit == filters.applied.limit}"
                                @click="apply('limit', limit)"
                            >
                                @{{ limit }}
                            </x-shop::dropdown.menu.item>
                        </x-slot>
                    </x-shop::dropdown>
                </div>

                <!-- Listing Mode Switcher -->
                <div
                    class="flex items-center rounded-full border border-av-line bg-white p-0.5"
                    role="group"
                    aria-label="@lang('aquavault::app.listing.toolbar.view')"
                >
                    <button
                        type="button"
                        class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-full text-xl transition"
                        :class="filters.applied.mode === 'grid' ? 'bg-av-brand text-white' : 'text-av-muted hover:text-av-ink'"
                        aria-label="@lang('shop::app.categories.toolbar.grid')"
                        :aria-pressed="filters.applied.mode === 'grid'"
                        @click="changeMode('grid')"
                    >
                        <span
                            class="icon-grid-view"
                            role="presentation"
                        ></span>
                    </button>

                    <button
                        type="button"
                        class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-full text-xl transition"
                        :class="filters.applied.mode === 'list' ? 'bg-av-brand text-white' : 'text-av-muted hover:text-av-ink'"
                        aria-label="@lang('shop::app.categories.toolbar.list')"
                        :aria-pressed="filters.applied.mode === 'list'"
                        @click="changeMode('list')"
                    >
                        <span
                            class="icon-listing"
                            role="presentation"
                        ></span>
                    </button>
                </div>

                {!! view_render_event('bagisto.shop.categories.toolbar.pagination.after') !!}
            </div>

            <!-- Mobile Toolbar -->
            <div class="md:hidden">
                <ul class="py-2">
                    <li
                        class="cursor-pointer px-5 py-3 text-sm text-av-ink"
                        :class="{'bg-av-primary-soft font-semibold text-av-primary': sort.value == filters.applied.sort}"
                        v-for="(sort, key) in filters.available.sort"
                        @click="apply('sort', sort.value)"
                    >
                        @{{ sort.title }}
                    </li>
                </ul>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-toolbar', {
            template: '#v-toolbar-template',

            data() {
                return {
                    filters: {
                        available: {
                            sort: @json($toolbar->getAvailableOrders()),

                            limit: @json($toolbar->getAvailableLimits()),

                            mode: @json($toolbar->getAvailableModes()),
                        },

                        default: {
                            sort: '{{ $toolbar->getOrder([])['value'] }}',

                            limit: '{{ $toolbar->getLimit([]) }}',

                            mode: '{{ $toolbar->getMode([]) }}',
                        },

                        applied: {
                            sort: '{{ $toolbar->getOrder($params ?? [])['value'] }}',

                            limit: '{{ $toolbar->getLimit($params ?? []) }}',

                            mode: '{{ $toolbar->getMode($params ?? []) }}',
                        }
                    }
                };
            },

            created() {
                let queryParams = new URLSearchParams(window.location.search);

                queryParams.forEach((value, filter) => {
                    if (this.isAvailable(filter, value)) {
                        this.filters.applied[filter] = value;
                    }
                });
            },

            mounted() {
                this.setFilters();
            },

            computed: {
                /**
                 * The title of the applied sort order.
                 */
                sortLabel() {
                    return this.filters.available.sort.find(sort => sort.value === this.filters.applied.sort)?.title;
                }
            },

            methods: {
                /**
                 * Whether a parameter in the address bar is a toolbar choice the store offers.
                 */
                isAvailable(filter, value) {
                    if (! ['sort', 'limit', 'mode'].includes(filter)) {
                        return false;
                    }

                    if (filter === 'sort') {
                        return this.filters.available.sort.some((sort) => sort.value === value);
                    }

                    return this.filters.available[filter].some((available) => String(available) === value);
                },

                /**
                 * Apply a sort order or page size.
                 */
                apply(type, value) {
                    this.filters.applied[type] = value;

                    this.setFilters();
                },

                /**
                 * Switch between the grid and the list.
                 */
                changeMode(value = 'grid') {
                    this.filters.applied['mode'] = value;

                    this.setFilters();
                },

                /**
                 * Report the choices that differ from the defaults to the listing.
                 */
                setFilters() {
                    let filters = {};

                    for (let key in this.filters.applied) {
                        if (this.filters.applied[key] != this.filters.default[key]) {
                            filters[key] = this.filters.applied[key];
                        }
                    }

                    this.$emit('filter-applied', {
                        default: this.filters.default,
                        applied: filters,
                    });
                }
            },
        });
    </script>
@endPushOnce
