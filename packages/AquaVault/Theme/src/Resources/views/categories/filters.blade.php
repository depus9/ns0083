{!! view_render_event('bagisto.shop.categories.view.filters.before') !!}

<!-- Desktop Filter Pills -->
<div
    class="min-w-0 flex-1"
    v-if="! isMobile"
>
    <!-- Filters Vue Component -->
    <v-filters
        layout="pills"
        @filter-applied="setFilters('filter', $event)"
        @filter-clear="clearFilters('filter', $event)"
    >
        @include('shop::categories.partials.filter-pills-shimmer')
    </v-filters>
</div>

<!-- Mobile Filters Navigation -->
<div
    class="fixed bottom-0 z-5 grid has-[.z-70:not([style*='display:_none'])]:z-60 w-full max-w-full grid-cols-[1fr_auto_1fr] items-center justify-items-center border-t border-av-line bg-white px-5 shadow-[0_-8px_24px_-12px_rgba(20,18,58,.2)] ltr:left-0 rtl:right-0"
    v-if="isMobile"
>
    <!-- Filter Drawer -->
    <x-shop::drawer
        position="left"
        width="100%"
        ::is-active="isDrawerActive.filter"
    >
        <!-- Drawer Toggler -->
        <x-slot:toggle>
            <div
                class="flex cursor-pointer items-center gap-x-2 px-2.5 py-3 text-sm font-semibold text-av-ink"
                @click="isDrawerActive.filter = true"
            >
                <span class="icon-funnel text-xl"></span>

                @lang('aquavault::app.listing.filters.title')
            </div>
        </x-slot>

        <!-- Drawer Header -->
        <x-slot:header>
            <div class="flex items-center justify-between">
                <p class="text-lg font-bold text-av-ink">
                    @lang('aquavault::app.listing.filters.title')
                </p>

                <button
                    type="button"
                    class="cursor-pointer text-sm font-semibold text-av-primary ltr:mr-12.5 rtl:ml-12.5"
                    @click="resetFilters"
                >
                    @lang('aquavault::app.listing.filters.reset')
                </button>
            </div>
        </x-slot>

        <!-- Drawer Content -->
        <x-slot:content>
            <!-- Filters Vue Component -->
            <v-filters
                @filter-applied="setFilters('filter', $event)"
                @filter-clear="clearFilters('filter', $event)"
            >
                <!-- Category Filter Shimmer Effect -->
                <x-shop::shimmer.categories.filters />
            </v-filters>
        </x-slot>
    </x-shop::drawer>

    <!-- Separator -->
    <span class="h-5 w-px bg-av-line"></span>

    <!-- Sort Drawer -->
    <x-shop::drawer
        position="bottom"
        width="100%"
        ::is-active="isDrawerActive.toolbar"
    >
        <!-- Drawer Toggler -->
        <x-slot:toggle>
            <div
                class="flex cursor-pointer items-center gap-x-2 px-2.5 py-3 text-sm font-semibold text-av-ink"
                @click="isDrawerActive.toolbar = true"
            >
                <span class="icon-sort text-xl"></span>

                @lang('aquavault::app.listing.toolbar.sort-by')
            </div>
        </x-slot>

        <!-- Drawer Header -->
        <x-slot:header>
            <div class="flex items-center justify-between">
                <p class="text-lg font-bold text-av-ink">
                    @lang('aquavault::app.listing.toolbar.sort-by')
                </p>
            </div>
        </x-slot>

        <!-- Drawer Content -->
        <x-slot:content class="px-0!">
            @include('shop::categories.toolbar')
        </x-slot>
    </x-shop::drawer>
</div>

{!! view_render_event('bagisto.shop.categories.view.filters.after') !!}

@pushOnce('scripts')
    <!-- Filters Vue template -->
    <script
        type="text/x-template"
        id="v-filters-template"
    >
        <!-- Filter Shimmer Effect -->
        <template v-if="isLoading">
            <template v-if="layout === 'pills'">
                @include('shop::categories.partials.filter-pills-shimmer')
            </template>

            <template v-else>
                <x-shop::shimmer.categories.filters />
            </template>
        </template>

        <!-- Filter Pills -->
        <div
            class="flex flex-wrap items-center gap-2"
            v-else-if="layout === 'pills'"
        >
            <v-filter-item
                ref="filterItemComponent"
                :key="filterIndex"
                :filter="filter"
                layout="pills"
                v-for='(filter, filterIndex) in filters.available'
                @values-applied="applyFilter(filter, $event)"
            >
            </v-filter-item>

            <button
                type="button"
                class="cursor-pointer px-2 text-sm font-semibold text-av-primary hover:underline"
                v-if="hasAppliedFilters"
                @click="clear()"
            >
                @lang('aquavault::app.listing.filters.clear-all')
            </button>
        </div>

        <!-- Filters Container -->
        <template v-else>
            <div class="journal-scroll grid grid-cols-[1fr] md:rounded-2xl md:border md:border-av-line md:bg-white md:px-5">
                <!-- Filters Header Container -->
                <div class="flex h-14 items-center justify-between border-b border-av-line max-md:hidden">
                    <p class="flex items-center gap-2 text-base font-bold text-av-ink">
                        <span
                            class="icon-filter text-xl"
                            role="presentation"
                        ></span>

                        @lang('aquavault::app.listing.filters.title')
                    </p>

                    <button
                        type="button"
                        class="cursor-pointer text-sm font-semibold text-av-primary transition hover:text-av-primary-dark disabled:cursor-default disabled:text-av-muted/60"
                        :disabled="! hasAppliedFilters"
                        @click="clear()"
                    >
                        @lang('aquavault::app.listing.filters.reset')
                    </button>
                </div>

                <!-- Filters Items Vue Component -->
                <v-filter-item
                    ref="filterItemComponent"
                    :key="filterIndex"
                    :filter="filter"
                    v-for='(filter, filterIndex) in filters.available'
                    @values-applied="applyFilter(filter, $event)"
                >
                </v-filter-item>
            </div>
        </template>
    </script>

    <!-- Filter Item Vue template -->
    <script
        type="text/x-template"
        id="v-filter-item-template"
    >
        <!-- Filter Pill -->
        <div
            class="relative"
            v-if="hasContent && layout === 'pills'"
            @keydown.esc="close(true)"
        >
            <button
                type="button"
                ref="pillToggle"
                class="av-filter-pill"
                :class="{ 'is-active': appliedCount || isOpen }"
                :aria-expanded="isOpen ? 'true' : 'false'"
                :aria-controls="`filter_panel_${filter.id}`"
                @click="toggle"
            >
                @{{ filter.name }}

                <span
                    class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-av-brand px-1.5 text-[11px] font-bold text-white"
                    v-if="appliedCount"
                >
                    @{{ appliedCount }}
                </span>

                <span
                    class="icon-arrow-down text-lg transition"
                    :class="{ 'rotate-180': isOpen }"
                    role="presentation"
                ></span>
            </button>

            <div
                :id="`filter_panel_${filter.id}`"
                class="absolute top-full z-20 mt-2 max-h-96 w-72 overflow-y-auto rounded-2xl border border-av-line bg-white p-4 shadow-[0_18px_40px_-12px_rgba(20,18,58,.25)] ltr:left-0 rtl:right-0"
                role="group"
                :aria-label="filter.name"
                v-show="isOpen"
            >
                @include('shop::categories.partials.filter-options')
            </div>
        </div>

        <!-- Filter Accordion -->
        <div
            class="border-b border-av-line last:border-b-0"
            v-else-if="hasContent"
        >
            <x-shop::accordion class="border-b-0">
                <!-- Filter Item Header -->
                <x-slot:header class="px-0 py-4 text-av-ink">
                    <p class="text-[15px] font-bold">
                        @{{ filter.name }}

                        <span
                            class="ltr:ml-1 rtl:mr-1 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-av-primary px-1.5 text-[11px] font-bold text-white"
                            v-if="appliedCount"
                        >
                            @{{ appliedCount }}
                        </span>
                    </p>
                </x-slot>

                <!-- Filter Item Content -->
                <x-slot:content class="rounded-none! bg-transparent! p-0! pb-4!">
                    @include('shop::categories.partials.filter-options')
                </x-slot>
            </x-shop::accordion>
        </div>
    </script>

    <script
        type="text/x-template"
        id="v-price-filter-template"
    >
        <div>
            <!-- Price Range Filter Shimmer -->
            <template v-if="isLoading">
                <x-shop::shimmer.range-slider />
            </template>

            <template v-else>
                <x-shop::range-slider
                    ::key="refreshKey"
                    default-type="price"
                    ::default-allowed-max-range="allowedMaxPrice"
                    ::default-min-range="minRange"
                    ::default-max-range="maxRange"
                    @change-range="setPriceRange($event)"
                />
            </template>
        </div>
    </script>

    <script type='module'>
        app.component('v-filters', {
            template: '#v-filters-template',

            props: {
                layout: {
                    type: String,
                    default: 'accordion',
                },
            },

            data() {
                return {
                    isLoading: true,

                    filters: {
                        available: {},

                        applied: {},
                    },
                };
            },

            computed: {
                /**
                 * Whether any filter other than the search query is applied.
                 */
                hasAppliedFilters() {
                    return Object.keys(this.filters.applied).some(key => key !== 'query');
                },
            },

            mounted() {
                this.getFilters();

                this.setFilters();

                this.$emitter.on('reset-listing-filters', this.clear);
            },

            beforeUnmount() {
                this.$emitter.off('reset-listing-filters', this.clear);
            },

            methods: {
                /**
                 * Fetch the filterable attributes of the category, or of the whole catalog on search.
                 */
                getFilters() {
                    this.$axios.get('{{ route("shop.api.categories.attributes") }}', {
                            params: {
                                category_id: "{{ isset($category) ? $category->id : ''  }}",
                            }
                        })
                        .then((response) => {
                            this.isLoading = false;

                            this.filters.available = response.data.data;
                        })
                        .catch((error) => {
                            console.log(error);
                        });
                },

                /**
                 * Read the applied filters from the address bar, leaving the toolbar's sort, limit and mode out.
                 */
                setFilters() {
                    let queryParams = new URLSearchParams(window.location.search);

                    queryParams.forEach((value, filter) => {
                        if (! ['sort', 'limit', 'mode'].includes(filter)) {
                            this.filters.applied[filter] = value.split(',');
                        }
                    });

                    this.$emit('filter-applied', this.filters.applied);
                },

                /**
                 * Apply the values chosen in one filter, dropping the filter when none are left.
                 */
                applyFilter(filter, values) {
                    if (values.length) {
                        this.filters.applied[filter.code] = values;
                    } else {
                        delete this.filters.applied[filter.code];
                    }

                    this.$emit('filter-applied', this.filters.applied);
                },

                /**
                 * Clear every filter, keeping the search query so a reset stays within the search.
                 */
                clear() {
                    const query = this.filters.applied.query;

                    this.filters.applied = query ? { query } : {};

                    (this.$refs.filterItemComponent ?? []).forEach((filterItem) => {
                        if (filterItem.filter.type === 'price') {
                            filterItem.$data.appliedValues = null;
                        } else {
                            filterItem.$data.appliedValues = [];
                        }
                    });

                    this.$emit('filter-applied', this.filters.applied);
                },
            },
        });

        app.component('v-filter-item', {
            template: '#v-filter-item-template',

            props: {
                filter: Object,

                layout: {
                    type: String,
                    default: 'accordion',
                },
            },

            data() {
                return {
                    options: [],

                    meta: null,

                    appliedValues: null,

                    currentPage: 1,

                    searchQuery: '',

                    isLoadingMore: true,

                    refreshKey: 0,

                    searchPlaceholderTemplate: @json(trans('aquavault::app.listing.filters.search')),

                    isOpen: false,
                }
            },

            computed: {
                /**
                 * Whether the filter has anything to show, so an attribute with no options is left out.
                 */
                hasContent() {
                    return this.filter.type === 'price'
                        || this.isLoadingMore
                        || this.options.length > 0
                        || this.searchQuery !== '';
                },

                /**
                 * Whether the filter has enough options to be worth searching.
                 */
                hasOptionSearch() {
                    return this.filter.type !== 'boolean'
                        && (
                            this.searchQuery !== ''
                            || (this.meta?.total ?? 0) > 8
                        );
                },

                /**
                 * How many of the filter's options are chosen.
                 */
                appliedCount() {
                    if (this.filter.type === 'price') {
                        return this.appliedValues ? 1 : 0;
                    }

                    return Array.isArray(this.appliedValues) ? this.appliedValues.length : 0;
                },

                /**
                 * The placeholder of the option search, naming the filter.
                 */
                searchPlaceholder() {
                    return this.searchPlaceholderTemplate.replace(':name', this.filter.name);
                },
            },

            created() {
                if (this.filter.type === 'price') {
                    this.appliedValues = this.$parent.$data.filters.applied[this.filter.code]?.join(',');
                } else {
                    this.appliedValues = this.$parent.$data.filters.applied[this.filter.code] ?? [];
                }
            },

            mounted() {
                this.fetchFilterOptions();
            },

            beforeUnmount() {
                document.removeEventListener('pointerdown', this.closeOnOutsidePress);
            },

            watch: {
                appliedValues: {
                    handler(newVal, oldVal) {
                        if (
                            this.filter.type === 'price'
                            && newVal !== oldVal
                            && ! newVal
                        ) {
                            this.refreshKey++;
                        }
                    }
                }
            },

            methods: {
                /**
                 * Open or close the pill's panel.
                 */
                toggle() {
                    if (this.isOpen) {
                        this.close();

                        return;
                    }

                    this.isOpen = true;

                    document.addEventListener('pointerdown', this.closeOnOutsidePress);
                },

                /**
                 * Close the pill's panel, handing focus back to the pill when asked.
                 */
                close(restoreFocus = false) {
                    this.isOpen = false;

                    document.removeEventListener('pointerdown', this.closeOnOutsidePress);

                    if (restoreFocus) {
                        this.$refs.pillToggle?.focus();
                    }
                },

                /**
                 * Close the pill's panel when the shopper presses anywhere outside it.
                 */
                closeOnOutsidePress(event) {
                    if (! this.$el.contains(event.target)) {
                        this.close();
                    }
                },

                /**
                 * Report the filter's chosen values, or its price range, to the filters panel.
                 */
                applyValue($event) {
                    if (this.filter.type === 'price') {
                        this.appliedValues = $event;

                        this.$emit('values-applied', this.appliedValues);

                        return;
                    }

                    this.$emit('values-applied', this.appliedValues);
                },

                /**
                 * Search the options from the first page.
                 */
                searchOptions() {
                    this.currentPage = 1;

                    this.fetchFilterOptions(true);
                },

                /**
                 * Load the next page of options below those shown.
                 */
                loadMoreOptions() {
                    this.currentPage++;

                    this.fetchFilterOptions(false);
                },

                /**
                 * Fetch a page of the filter's options, replacing or extending those shown.
                 */
                fetchFilterOptions(replace = true) {
                    this.isLoadingMore = true;

                    const url = `{{ route("shop.api.categories.attribute_options", 'attribute_id') }}`.replace('attribute_id', this.filter.id);

                    this.$axios.get(url, {
                        params: {
                            page: this.currentPage,
                            search: this.searchQuery,
                        }
                    })
                    .then(response => {
                        this.isLoadingMore = false;

                        this.options = replace
                            ? response.data.data
                            : [...this.options, ...response.data.data];

                        this.meta = response.data.meta;
                    })
                    .catch(error => {
                        this.isLoadingMore = false;
                    });
                },
            },
        });

        app.component('v-price-filter', {
            template: '#v-price-filter-template',

            props: ['defaultPriceRange', 'defaultAttributeCode'],

            data() {
                return {
                    refreshKey: 0,
                    isLoading: true,
                    allowedMaxPrice: 100,
                    priceRange: null,
                };
            },

            computed: {
                /**
                 * The lower end of the chosen price range.
                 */
                minRange() {
                    let priceRange = (this.priceRange || '0,100').split(',');

                    return priceRange[0];
                },

                /**
                 * The upper end of the chosen price range.
                 */
                maxRange() {
                    let priceRange = (this.priceRange || '0,100').split(',');

                    return priceRange[1];
                }
            },

            created() {
                let defaultRange = Array.isArray(this.defaultPriceRange)
                    ? this.defaultPriceRange.join(',')
                    : this.defaultPriceRange;

                this.priceRange = defaultRange || [0, 100].join(',');
            },

            mounted() {
                this.getMaxPrice();
            },

            methods: {
                /**
                 * Fetch the highest price in the listing, keeping the default range when there is none.
                 */
                getMaxPrice() {
                    this.$axios.get('{{ route("shop.api.categories.max_price", isset($category) && $category->id ? $category->id : null) }}', {
                            params: {
                                attribute_code: this.defaultAttributeCode || 'price',
                            }
                        })
                        .then((response) => {
                            this.isLoading = false;

                            if (response.data.data.max_price) {
                                this.allowedMaxPrice = response.data.data.max_price;
                            }

                            if (! this.defaultPriceRange) {
                                this.priceRange = [0, this.allowedMaxPrice].join(',');
                            }

                            ++this.refreshKey;
                        })
                        .catch((error) => {
                            console.log(error);
                        });
                },

                /**
                 * Report the range the slider settled on.
                 */
                setPriceRange($event) {
                    this.priceRange = [$event.minRange, $event.maxRange].join(',');

                    this.$emit('set-price-range', this.priceRange);
                },
            },
        });
    </script>
@endPushOnce
