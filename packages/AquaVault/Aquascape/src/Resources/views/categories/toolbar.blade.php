{!! view_render_event('bagisto.shop.categories.view.toolbar.before') !!}

<v-toolbar @filter-applied='setFilters("toolbar", $event)'></v-toolbar>

{!! view_render_event('bagisto.shop.categories.view.toolbar.after') !!}

@inject('toolbar' , \Webkul\Product\Helpers\Toolbar::class)

@pushOnce('scripts')
    <script
        type="text/x-template"
        id='v-toolbar-template'
    >
        {!! view_render_event('bagisto.shop.categories.toolbar.filter.before') !!}

        <!-- Sort -->
        <label class="flex items-center gap-2 text-base text-av-muted">
            <span class="max-sm:sr-only">@lang('aquascape::app.listing.sort')</span>

            <select
                class="aq-select"
                :value="filters.applied.sort"
                @change="apply('sort', $event.target.value)"
            >
                <option
                    v-for="sort in filters.available.sort"
                    :value="sort.value"
                >
                    @{{ sort.title }}
                </option>
            </select>
        </label>

        {!! view_render_event('bagisto.shop.categories.toolbar.filter.after') !!}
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
