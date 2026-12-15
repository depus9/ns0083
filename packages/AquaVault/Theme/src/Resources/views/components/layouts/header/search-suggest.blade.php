@props(['size' => 'default'])

<v-av-search-suggest size="{{ $size }}"></v-av-search-suggest>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-av-search-suggest-template"
    >
        <div
            class="absolute inset-x-0 top-full z-40 mt-2 overflow-hidden rounded-2xl border border-av-line bg-white text-av-ink shadow-[0_24px_48px_-20px_rgb(20_18_58/.35)]"
            :class="size === 'compact' ? 'max-w-xl' : ''"
            v-if="isOpen"
            @mousedown.prevent
        >
            <div
                class="flex items-center gap-2 px-4 py-3 text-sm text-av-muted"
                role="status"
                v-if="isLoading && ! products.length && ! categories.length"
            >
                <span class="h-4 w-4 animate-spin rounded-full border-2 border-av-line border-t-av-primary"></span>

                @lang('aquavault::app.search.suggest.searching')
            </div>

            <ul
                :id="listId"
                class="max-h-[70vh] overflow-y-auto p-2"
                role="listbox"
                :aria-label="labels.results"
                v-else
            >
                <template v-if="categories.length">
                    <li
                        class="px-3 pb-1 pt-2 text-[11px] font-bold uppercase tracking-[.1em] text-av-muted"
                        role="presentation"
                    >
                        @lang('aquavault::app.search.suggest.categories')
                    </li>

                    <li
                        v-for="(category, index) in categories"
                        :key="'c' + category.url"
                        :id="optionId(index)"
                        role="option"
                        :aria-selected="activeIndex === index"
                    >
                        <a
                            :href="category.url"
                            class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-semibold transition"
                            :class="activeIndex === index ? 'bg-av-primary-soft text-av-primary' : 'hover:bg-av-surface-2'"
                            tabindex="-1"
                        >
                            <span
                                class="icon-listing text-lg text-av-muted"
                                role="presentation"
                            ></span>

                            <span>
                                @{{ category.name }}

                                <span
                                    class="block text-xs font-medium text-av-muted"
                                    v-if="category.parent"
                                >
                                    @{{ category.parent }}
                                </span>
                            </span>
                        </a>
                    </li>
                </template>

                <template v-if="products.length">
                    <li
                        class="px-3 pb-1 pt-2 text-[11px] font-bold uppercase tracking-[.1em] text-av-muted"
                        role="presentation"
                    >
                        @lang('aquavault::app.search.suggest.products')
                    </li>

                    <li
                        v-for="(product, index) in products"
                        :key="'p' + product.id"
                        :id="optionId(categories.length + index)"
                        role="option"
                        :aria-selected="activeIndex === categories.length + index"
                    >
                        <a
                            :href="productUrl(product)"
                            class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                            :class="activeIndex === categories.length + index ? 'bg-av-primary-soft' : 'hover:bg-av-surface-2'"
                            tabindex="-1"
                        >
                            <img
                                :src="product.base_image.small_image_url"
                                class="h-12 w-12 shrink-0 rounded-lg bg-av-surface-2 object-cover"
                                width="48"
                                height="48"
                                alt=""
                            >

                            <span class="min-w-0 flex-1 truncate text-sm font-semibold">
                                @{{ product.name }}
                            </span>

                            <span class="shrink-0 text-sm font-bold text-av-primary">
                                @{{ product.min_price }}
                            </span>
                        </a>
                    </li>
                </template>

                <li
                    class="px-3 py-3 text-sm text-av-muted"
                    role="presentation"
                    v-if="! isLoading && ! products.length && ! categories.length"
                    v-text="noMatchesText"
                ></li>

                <li
                    :id="optionId(optionCount - 1)"
                    class="mt-1 border-t border-av-line pt-1"
                    role="option"
                    :aria-selected="activeIndex === optionCount - 1"
                >
                    <a
                        :href="searchUrl"
                        class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-bold text-av-primary transition"
                        :class="activeIndex === optionCount - 1 ? 'bg-av-primary-soft' : 'hover:bg-av-surface-2'"
                        tabindex="-1"
                    >
                        <span v-text="seeAllText"></span>

                        <span
                            class="icon-arrow-right text-lg rtl:icon-arrow-left"
                            role="presentation"
                        ></span>
                    </a>
                </li>
            </ul>
        </div>
    </script>

    <script type="module">
        let avSearchSuggestCount = 0;

        app.component('v-av-search-suggest', {
            template: '#v-av-search-suggest-template',

            props: ['size'],

            data() {
                avSearchSuggestCount += 1;

                return {
                    uid: 'av-search-suggest-' + avSearchSuggestCount,

                    input: null,

                    query: '',

                    products: [],

                    categories: [],

                    categoryIndex: null,

                    isLoading: false,

                    isOpen: false,

                    activeIndex: -1,

                    timer: null,

                    controller: null,

                    minLength: {{ (int) core()->getConfigData('catalog.products.search.min_query_length') ?: 1 }},

                    urls: {
                        products: "{{ route('shop.api.products.index') }}",
                        categories: "{{ route('shop.api.categories.tree') }}",
                        search: "{{ route('shop.search.index') }}",
                        product: "{{ url('/') }}",
                    },

                    labels: {
                        results: @json(trans('aquavault::app.search.suggest.results')),
                        seeAll: @json(trans('aquavault::app.search.suggest.see-all')),
                        noMatches: @json(trans('aquavault::app.search.suggest.no-matches')),
                    },
                };
            },

            computed: {
                /**
                 * The element id of the suggestion list the search box controls.
                 */
                listId() {
                    return this.uid + '-list';
                },

                /**
                 * How many suggestions can be moved through with the arrow keys, the "see all" row included.
                 */
                optionCount() {
                    return this.categories.length + this.products.length + 1;
                },

                /**
                 * Link to the full search results for what has been typed.
                 */
                searchUrl() {
                    return this.urls.search + '?query=' + encodeURIComponent(this.query);
                },

                /**
                 * Text of the "see all results" row.
                 */
                seeAllText() {
                    return this.labels.seeAll.replace(':query', this.query);
                },

                /**
                 * Text shown when nothing matches.
                 */
                noMatchesText() {
                    return this.labels.noMatches.replace(':query', this.query);
                },
            },

            mounted() {
                this.input = this.$el.parentElement?.querySelector('input[name="query"]');

                if (! this.input) {
                    return;
                }

                this.input.setAttribute('role', 'combobox');
                this.input.setAttribute('aria-autocomplete', 'list');
                this.input.setAttribute('aria-expanded', 'false');
                this.input.setAttribute('aria-controls', this.listId);
                this.input.setAttribute('autocomplete', 'off');

                this.input.addEventListener('input', this.onInput);
                this.input.addEventListener('keydown', this.onKeydown);
                this.input.addEventListener('focus', this.onFocus);
                this.input.addEventListener('blur', this.close);
            },

            beforeUnmount() {
                if (! this.input) {
                    return;
                }

                this.input.removeEventListener('input', this.onInput);
                this.input.removeEventListener('keydown', this.onKeydown);
                this.input.removeEventListener('focus', this.onFocus);
                this.input.removeEventListener('blur', this.close);
            },

            watch: {
                isOpen(isOpen) {
                    this.input?.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                },

                activeIndex(index) {
                    if (index < 0) {
                        this.input?.removeAttribute('aria-activedescendant');

                        return;
                    }

                    this.input?.setAttribute('aria-activedescendant', this.optionId(index));
                },
            },

            methods: {
                /**
                 * Search again a moment after the visitor stops typing.
                 */
                onInput() {
                    this.query = this.input.value.trim();

                    clearTimeout(this.timer);

                    if (this.query.length < this.minLength) {
                        this.close();

                        return;
                    }

                    this.isLoading = true;

                    this.isOpen = true;

                    this.timer = setTimeout(this.search, 250);
                },

                /**
                 * Reopen the suggestions for a query still in the box.
                 */
                onFocus() {
                    this.loadCategories();

                    if (this.query.length >= this.minLength) {
                        this.isOpen = true;
                    }
                },

                /**
                 * Move through the suggestions with the arrow keys, open one with Enter, and close them with Escape.
                 */
                onKeydown(event) {
                    if (! this.isOpen) {
                        return;
                    }

                    if (event.key === 'ArrowDown') {
                        event.preventDefault();

                        this.activeIndex = (this.activeIndex + 1) % this.optionCount;
                    } else if (event.key === 'ArrowUp') {
                        event.preventDefault();

                        this.activeIndex = this.activeIndex <= 0 ? this.optionCount - 1 : this.activeIndex - 1;
                    } else if (event.key === 'Escape') {
                        this.close();
                    } else if (
                        event.key === 'Enter'
                        && this.activeIndex >= 0
                    ) {
                        event.preventDefault();

                        window.location.href = this.urlAt(this.activeIndex);
                    }
                },

                /**
                 * Fetch the products matching the query, dropping any answer to an older one.
                 */
                search() {
                    this.controller?.abort();

                    this.controller = new AbortController();

                    const query = this.query;

                    this.categories = this.matchCategories(query);

                    this.$axios.get(this.urls.products, {
                        params: { query, limit: 5, suggest: 0 },
                        signal: this.controller.signal,
                    })
                        .then(response => {
                            if (query !== this.query) {
                                return;
                            }

                            this.products = response.data.data;

                            this.activeIndex = -1;

                            this.isLoading = false;
                        })
                        .catch(() => {});
                },

                /**
                 * Load the storefront category tree once, flattened, so categories match as the visitor types.
                 */
                loadCategories() {
                    if (this.categoryIndex) {
                        return;
                    }

                    this.categoryIndex = [];

                    this.$axios.get(this.urls.categories)
                        .then(response => {
                            const flatten = (categories, parent = null) => categories.flatMap(category => [
                                { name: category.name, url: category.url, parent },
                                ...flatten(category.children ?? [], category.name),
                            ]);

                            this.categoryIndex = flatten(response.data.data ?? []);

                            if (this.query.length >= this.minLength) {
                                this.categories = this.matchCategories(this.query);
                            }
                        })
                        .catch(() => {});
                },

                /**
                 * Get up to three categories whose name contains the query, those with a word starting with it first.
                 */
                matchCategories(query) {
                    const needle = query.toLowerCase();

                    const startsAWord = name => name.toLowerCase().split(/[^a-z0-9]+/).some(word => word.startsWith(needle));

                    return (this.categoryIndex ?? [])
                        .filter(category => category.name.toLowerCase().includes(needle))
                        .sort((first, second) => startsAWord(second.name) - startsAWord(first.name))
                        .slice(0, 3);
                },

                /**
                 * Get the address a suggestion leads to.
                 */
                urlAt(index) {
                    if (index < this.categories.length) {
                        return this.categories[index].url;
                    }

                    const product = this.products[index - this.categories.length];

                    return product ? this.productUrl(product) : this.searchUrl;
                },

                /**
                 * Get a product's storefront address.
                 */
                productUrl(product) {
                    return this.urls.product + '/' + product.url_key;
                },

                /**
                 * Get the element id of the suggestion at a position.
                 */
                optionId(index) {
                    return this.uid + '-option-' + index;
                },

                /**
                 * Hide the suggestions.
                 */
                close() {
                    this.isOpen = false;

                    this.activeIndex = -1;
                },
            },
        });
    </script>
@endPushOnce
