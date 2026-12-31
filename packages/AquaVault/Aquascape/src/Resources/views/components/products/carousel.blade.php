@php
    $initialProducts = app(\AquaVault\Theme\Support\CarouselData::class)->products($src, 8, $excludeId ?? null);
@endphp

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
        <section
            class="pt-24 max-lg:pt-16"
            v-if="! isLoading && products.length"
        >
            <div class="mx-auto flex max-w-[1400px] items-end justify-between gap-6 px-12 max-lg:px-5">
                <h2 class="aq-title">@{{ title }}</h2>

                <div class="flex shrink-0 items-center gap-5 pb-1.5">
                    <a
                        class="aq-link"
                        :href="navigationLink"
                        v-if="navigationLink"
                    >
                        @lang('shop::app.components.products.carousel.view-all')
                    </a>

                    <div
                        class="flex gap-2 max-lg:hidden"
                        v-if="products.length > 4"
                    >
                        <button
                            type="button"
                            class="aq-round icon-arrow-left bg-av-surface-3! hover:bg-av-brand! rtl:icon-arrow-right"
                            aria-label="@lang('shop::app.components.products.carousel.previous')"
                            @click="swipeLeft"
                        ></button>

                        <button
                            type="button"
                            class="aq-round icon-arrow-right bg-av-surface-3! hover:bg-av-brand! rtl:icon-arrow-left"
                            aria-label="@lang('shop::app.components.products.carousel.next')"
                            @click="swipeRight"
                        ></button>
                    </div>
                </div>
            </div>

            <div
                ref="swiperContainer"
                class="scrollbar-hide mt-9 flex snap-x gap-6 overflow-x-auto scroll-smooth px-[max(48px,calc(50vw-652px))] pb-2 scroll-px-[max(48px,calc(50vw-652px))] max-lg:mt-6 max-lg:gap-3.5 max-lg:scroll-px-5 max-lg:px-5"
            >
                <x-shop::products.card
                    class="w-[min(300px,56vw)]! shrink-0 snap-start"
                    v-for="(product, index) in products"
                    ::key="product.id"
                    ::style="{ '--aq-order': index }"
                />
            </div>
        </section>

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

                    offset: 320,
                };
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
