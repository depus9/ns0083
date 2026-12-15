@php($initialCategories = app(\AquaVault\Theme\Support\CarouselData::class)->categories($src))

<v-categories-carousel
    src="{{ $src }}"
    title="{{ $title }}"
    navigation-link="{{ $navigationLink ?? '' }}"
    @if (! is_null($initialCategories))
        :initial-categories="{{ json_encode($initialCategories) }}"
    @endif
>
    <x-shop::shimmer.categories.carousel
        :count="8"
        :navigation-link="$navigationLink ?? false"
    />
</v-categories-carousel>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-categories-carousel-template"
    >
        <div
            class="container mt-14 max-md:mt-10"
            v-if="! isLoading && categories?.length"
        >
            <div class="flex items-end justify-between gap-4">
                <h2 class="av-section-title">
                    @{{ titleWords.lead }}

                    <span class="av-grad-text av-grad-text-sweep">@{{ titleWords.last }}</span>
                </h2>

                <div
                    class="flex items-center gap-3 max-md:hidden"
                    v-if="categories.length > 6"
                >
                    <button
                        type="button"
                        class="icon-arrow-left-stylish flex h-10 w-10 items-center justify-center rounded-full border border-av-line bg-white text-xl transition hover:border-av-primary hover:text-av-primary rtl:icon-arrow-right-stylish"
                        aria-label="@lang('shop::app.components.carousel.previous')"
                        @click="swipeLeft"
                    >
                    </button>

                    <button
                        type="button"
                        class="icon-arrow-right-stylish flex h-10 w-10 items-center justify-center rounded-full border border-av-line bg-white text-xl transition hover:border-av-primary hover:text-av-primary rtl:icon-arrow-left-stylish"
                        aria-label="@lang('shop::app.components.carousel.next')"
                        @click="swipeRight"
                    >
                    </button>
                </div>
            </div>

            <div
                ref="swiperContainer"
                class="av-glow-cycle scrollbar-hide mt-6 flex gap-4 overflow-auto scroll-smooth max-md:mt-4 max-md:gap-3"
            >
                <a
                    class="av-glow group grid min-w-44 max-w-44 content-start gap-3 rounded-2xl border border-av-line p-3 transition hover:border-av-primary hover:shadow-[0_12px_30px_-12px_rgba(20,18,58,.25)] max-sm:min-w-36 max-sm:max-w-36"
                    :href="category.slug"
                    :aria-label="category.name"
                    v-for="category in categories"
                >
                    <div class="overflow-hidden rounded-xl bg-av-surface-3">
                        <x-shop::media.images.lazy
                            ::src="category.logo?.small_image_url || fallback"
                            ::srcset="`
                                ${(category.logo?.small_image_url || fallback)} 60w,
                                ${(category.logo?.medium_image_url || fallback)} 110w,
                                ${(category.logo?.large_image_url || fallback)} 300w
                            `"
                            sizes="(max-width: 640px) 140px, 170px"
                            width="170"
                            height="170"
                            class="aspect-square w-full object-cover transition duration-300 group-hover:scale-105"
                            ::alt="category.name"
                        />
                    </div>

                    <p
                        class="line-clamp-2 text-center text-sm font-semibold text-av-ink wrap-anywhere group-hover:text-av-primary"
                        :title="category.name"
                        v-text="category.name"
                    >
                    </p>
                </a>
            </div>
        </div>

        <!-- Category Carousel Shimmer -->
        <template v-if="isLoading">
            <x-shop::shimmer.categories.carousel
                :count="8"
                :navigation-link="$navigationLink ?? false"
            />
        </template>
    </script>

    <script type="module">
        app.component('v-categories-carousel', {
            template: '#v-categories-carousel-template',

            props: [
                'src',
                'title',
                'navigationLink',
                'initialCategories',
            ],

            data() {
                return {
                    isLoading: ! this.initialCategories,

                    categories: this.initialCategories ?? [],

                    offset: 192,

                    fallback: "{{ product_image()->getPlaceholderUrl('small') }}",

                    defaultTitle: @json(trans('aquavault::app.categories.carousel.title')),
                };
            },

            computed: {
                /**
                 * The title split before its last word, which is drawn in the brand gradient.
                 */
                titleWords() {
                    const words = (this.title || this.defaultTitle).trim().split(/\s+/);

                    return {
                        last: words.pop(),
                        lead: words.join(' '),
                    };
                },
            },

            mounted() {
                if (! this.initialCategories) {
                    this.getCategories();
                }
            },

            methods: {
                /**
                 * Fetch the categories the carousel shows, when the page did not already embed them.
                 */
                getCategories() {
                    this.$axios.get(this.src)
                        .then(response => {
                            this.isLoading = false;

                            this.categories = response.data.data;
                        }).catch(error => {
                            console.log(error);
                        });
                },

                /**
                 * Scroll the carousel back by one step.
                 */
                swipeLeft() {
                    const container = this.$refs.swiperContainer;

                    container.scrollLeft -= this.offset;
                },

                /**
                 * Scroll the carousel on by one step.
                 */
                swipeRight() {
                    const container = this.$refs.swiperContainer;

                    container.scrollLeft += this.offset;
                },
            },
        });
    </script>
@endPushOnce
