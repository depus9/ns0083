{!! view_render_event('bagisto.shop.categories.view.filters.before') !!}

<!-- Filter Rail -->
<aside
    class="sticky top-28 max-h-[calc(100dvh-8rem)] w-66 shrink-0 self-start overflow-y-auto pb-6 pr-2 [scrollbar-width:thin]"
    aria-label="@lang('aquascape::app.listing.filters')"
    v-if="! isMobile"
>
    <v-filters
        @filter-applied="setFilters('filter', $event)"
        @filter-clear="clearFilters('filter', $event)"
    ></v-filters>
</aside>

<!-- Phone Filter Sheet -->
<dialog
    ref="filterSheet"
    class="aq-sheet"
    aria-label="@lang('aquascape::app.listing.filters')"
    v-if="isMobile"
>
    <div class="flex h-full flex-col">
        <div class="flex items-center justify-between px-5 py-3">
            <h2 class="font-dmserif text-3xl text-av-brand">@lang('aquascape::app.listing.filters')</h2>

            <button
                type="button"
                class="aq-link ml-auto mr-3 cursor-pointer text-[15px]"
                v-if="hasAppliedFilters"
                @click="resetFilters"
            >
                @lang('aquascape::app.listing.clear')
            </button>

            <button
                type="button"
                class="icon-cancel flex h-11 w-11 cursor-pointer items-center justify-center text-2xl"
                aria-label="@lang('aquascape::app.listing.close')"
                @click="$refs.filterSheet.close()"
            ></button>
        </div>

        <div class="flex-1 overflow-y-auto px-5">
            <v-filters
                @filter-applied="setFilters('filter', $event)"
                @filter-clear="clearFilters('filter', $event)"
            ></v-filters>
        </div>

        <div class="border-t border-av-line p-4">
            <button
                type="button"
                class="aq-button w-full"
                @click="$refs.filterSheet.close()"
            >
                @{{ showLabel }}
            </button>
        </div>
    </div>
</dialog>

{!! view_render_event('bagisto.shop.categories.view.filters.after') !!}

@pushOnce('scripts')
    <!-- Filters Vue template -->
    <script
        type="text/x-template"
        id="v-filters-template"
    >
        <div
            class="grid gap-3"
            v-if="isLoading"
        >
            <span
                class="shimmer h-10 rounded-full"
                v-for="line in 6"
            ></span>
        </div>

        <div v-else>
            <v-filter-item
                ref="filterItemComponent"
                :key="filterIndex"
                :filter="filter"
                v-for="(filter, filterIndex) in filters.available"
                @values-applied="applyFilter(filter, $event)"
            >
            </v-filter-item>
        </div>
    </script>

    <!-- Filter Item Vue template -->
    <script
        type="text/x-template"
        id="v-filter-item-template"
    >
        <fieldset
            class="mb-7"
            v-if="hasContent"
        >
            <legend class="mb-3 text-[17px] font-bold text-av-brand">@{{ filter.name }}</legend>

            <!-- Price -->
            <v-price-filter
                :key="refreshKey"
                :default-price-range="appliedValues"
                :default-attribute-code="filter.code"
                v-if="filter.type === 'price'"
                @set-price-range="applyValue($event)"
            >
            </v-price-filter>

            <template v-else>
                <input
                    type="search"
                    class="mb-3 block h-11 w-full rounded-full border-0 bg-av-surface-3 px-4 text-base text-av-ink outline-hidden placeholder:text-av-muted focus:ring-2 focus:ring-av-brand"
                    :placeholder="searchPlaceholder"
                    :aria-label="searchPlaceholder"
                    v-if="hasOptionSearch"
                    v-model="searchQuery"
                    v-debounce:500="searchOptions"
                >

                <ul class="flex flex-wrap gap-2">
                    <li
                        v-for="option in options"
                        :key="`${filter.id}_${option.id}`"
                    >
                        <input
                            type="checkbox"
                            :id="`filter_${filter.id}_option_${option.id}`"
                            class="peer sr-only"
                            :value="option.id"
                            v-model="appliedValues"
                            @change="applyValue"
                        >

                        <label
                            class="aq-chip"
                            :for="`filter_${filter.id}_option_${option.id}`"
                        >
                            @{{ option.name }}
                        </label>
                    </li>

                    <li
                        class="text-sm text-av-muted"
                        v-if="! options.length && ! isLoadingMore"
                    >
                        @lang('shop::app.categories.filters.search.no-options-available')
                    </li>
                </ul>

                <button
                    type="button"
                    class="aq-link mt-3 cursor-pointer text-sm"
                    :disabled="isLoadingMore"
                    v-if="meta && meta.current_page < meta.last_page"
                    @click="loadMoreOptions"
                >
                    @lang('shop::app.categories.filters.search.load-more')
                </button>
            </template>
        </fieldset>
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
