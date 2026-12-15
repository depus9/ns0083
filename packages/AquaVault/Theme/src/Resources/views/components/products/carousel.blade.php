@php($initialProducts = app(\AquaVault\Theme\Support\CarouselData::class)->products($src, 8, $excludeId ?? null))

<v-products-carousel
    src="{{ $src }}"
    title="{{ $title }}"
    navigation-link="{{ $navigationLink ?? '' }}"
    exclude-id="{{ $excludeId ?? '' }}"
    @if (! is_null($initialProducts))
        :initial-products="{{ json_encode($initialProducts) }}"
    @endif
>
    <x-shop::shimmer.products.carousel :navigation-link="$navigationLink ?? false" />
</v-products-carousel>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-products-carousel-template"
    >
        <div
            class="container mt-14 max-md:mt-10"
            v-if="! isLoading && products.length"
        >
            <div class="flex items-end justify-between gap-4">
                <h2 class="av-section-title">
                    @{{ titleWords.lead }}

                    <span class="av-grad-text av-grad-text-sweep">@{{ titleWords.last }}</span>
                </h2>

                <div class="flex items-center gap-3">
                    <a
                        :href="navigationLink"
                        class="av-badge px-3.5 py-1.5 text-sm transition hover:bg-av-brand hover:text-white"
                        v-if="navigationLink"
                    >
                        @lang('shop::app.components.products.carousel.view-all')

                        <span
                            class="icon-arrow-right text-lg rtl:icon-arrow-left"
                            role="presentation"
                        ></span>
                    </a>

                    <template v-if="products.length > 4">
                        <button
                            type="button"
                            class="icon-arrow-left-stylish flex h-10 w-10 items-center justify-center rounded-full border border-av-line bg-white text-xl transition hover:border-av-primary hover:text-av-primary max-lg:hidden rtl:icon-arrow-right-stylish"
                            aria-label="@lang('shop::app.components.products.carousel.previous')"
                            @click="swipeLeft"
                        >
                        </button>

                        <button
                            type="button"
                            class="icon-arrow-right-stylish flex h-10 w-10 items-center justify-center rounded-full border border-av-line bg-white text-xl transition hover:border-av-primary hover:text-av-primary max-lg:hidden rtl:icon-arrow-left-stylish"
                            aria-label="@lang('shop::app.components.products.carousel.next')"
                            @click="swipeRight"
                        >
                        </button>
                    </template>
                </div>
            </div>

            <div
                ref="swiperContainer"
                class="scrollbar-hide mt-6 flex gap-5 overflow-auto scroll-smooth pb-2.5 [&>*]:flex-0 max-md:mt-4 max-md:gap-3"
            >
                <x-shop::products.card
                    class="min-w-62.5 max-w-62.5 max-md:min-w-52 max-md:max-w-52 max-sm:min-w-44 max-sm:max-w-44"
                    v-for="product in products"
                />
            </div>
        </div>

        <!-- Product Card Listing -->
        <template v-if="isLoading">
            <x-shop::shimmer.products.carousel :navigation-link="$navigationLink ?? false" />
        </template>
    </script>

    <script type="module">
        app.component('v-products-carousel', {
            template: '#v-products-carousel-template',

            props: [
                'src',
                'title',
                'navigationLink',
                'excludeId',
                'initialProducts',
            ],

            data() {
                return {
                    isLoading: ! this.initialProducts,

                    products: this.initialProducts ?? [],

                    offset: 270,
                };
            },

            computed: {
                /**
                 * The title split before its last word, which is drawn in the brand gradient.
                 */
                titleWords() {
                    const words = (this.title ?? '').trim().split(/\s+/);

                    return {
                        last: words.pop(),
                        lead: words.join(' '),
                    };
                },
            },

            mounted() {
                if (! this.initialProducts) {
                    this.getProducts();
                }
            },

            methods: {
                /**
                 * Fetch the products the carousel shows when the page did not embed them, leaving out the one it is about.
                 */
                getProducts() {
                    this.$axios.get(this.src)
                        .then(response => {
                            this.isLoading = false;

                            this.products = response.data.data
                                .filter(product => String(product.id) !== String(this.excludeId))
                                .slice(0, 8);
                        }).catch(error => {
                            console.log(error);
                        });
                },

                /**
                 * Scroll the carousel back by one step.
                 */
                swipeLeft() {
                    this.$refs.swiperContainer.scrollLeft -= this.offset;
                },

                /**
                 * Scroll the carousel on by one step, returning to the start once the end is reached.
                 */
                swipeRight() {
                    const container = this.$refs.swiperContainer;

                    if (container.scrollLeft + container.clientWidth >= container.scrollWidth) {
                        container.scrollLeft = 0;

                        return;
                    }

                    container.scrollLeft += this.offset;
                },
            },
        });
    </script>
@endPushOnce
