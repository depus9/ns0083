@php
    $slides = app(\AquaVault\Aquascape\Support\HeroSlides::class)->for($options['slides'] ?? []);
@endphp

@if ($slides)
    <v-plant-hero :slides="{{ json_encode($slides) }}">
        <div
            class="aq-hero -mt-21 h-[min(860px,100svh)] max-lg:-mt-18"
            style="--aq-tint: {{ $slides[0]['color'] }}"
        ></div>
    </v-plant-hero>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-plant-hero-template"
        >
            <section
                class="aq-hero relative isolate -mt-21 overflow-hidden max-lg:-mt-18"
                :style="{ '--aq-tint': slide.color }"
                aria-roledescription="carousel"
                @pointerdown="startSwipe"
                @pointerup="endSwipe"
                @keydown.left="show(current - 1)"
                @keydown.right="show(current + 1)"
            >
                <span
                    class="aq-bubble"
                    v-for="bubble in bubbles"
                    :style="bubble"
                    aria-hidden="true"
                ></span>

                <div class="relative z-1 mx-auto grid max-w-[1400px] grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)_minmax(0,.8fr)] items-end gap-x-8 px-12 pb-9 pt-32 max-lg:flex max-lg:flex-col max-lg:items-stretch max-lg:gap-0 max-lg:px-5 max-lg:pb-6 max-lg:pt-24 lg:h-[min(860px,100svh)] lg:min-h-160">
                    <!-- Message -->
                    <div class="self-center pb-10 max-lg:self-auto max-lg:pb-0">
                        <h1 class="font-dmserif text-[clamp(42px,5vw,76px)] leading-[1] tracking-[-.018em] text-av-brand max-lg:max-w-[9.5em]">
                            {{ $options['heading'] ?? '' }}
                        </h1>

                        <p class="mt-5 max-w-90 text-lg leading-relaxed text-av-ink max-lg:mt-3 max-lg:text-base">
                            {{ $options['text'] ?? '' }}
                        </p>

                        @if (filled($options['button_label'] ?? null))
                            <a
                                href="{{ url($options['button_link'] ?: '/search') }}"
                                class="aq-button mt-7 max-lg:hidden"
                            >
                                {{ $options['button_label'] }}
                            </a>
                        @endif
                    </div>

                    <!-- Plant -->
                    <div class="relative h-full min-h-0 max-lg:h-[36svh] max-lg:min-h-64">
                        <transition :name="canMove ? 'aq-vessel' : ''">
                            <a
                                class="absolute inset-0 block"
                                :key="slide.id"
                                :href="slide.url"
                                :aria-label="slide.name"
                                draggable="false"
                            >
                                <v-shoal
                                    :fish="fish"
                                    :water="water"
                                    :size=".175"
                                    :startled="hasChanged"
                                >
                                    <img
                                        class="aq-vessel"
                                        :src="slide.image"
                                        alt=""
                                        width="880"
                                        height="900"
                                        fetchpriority="high"
                                        draggable="false"
                                    >
                                </v-shoal>
                            </a>
                        </transition>
                    </div>

                    <!-- Buy -->
                    <div
                        class="self-center text-av-brand max-lg:mt-3 max-lg:flex max-lg:items-end max-lg:justify-between max-lg:gap-4"
                        aria-live="polite"
                    >
                        <div>
                            <h2 class="font-dmserif text-[clamp(28px,2.9vw,42px)] leading-[1.05]">
                                <a :href="slide.url">@{{ slide.name }}</a>
                            </h2>

                            <p class="mt-2 max-w-64 text-base leading-snug text-av-ink">@{{ slide.note }}</p>

                            <p
                                class="mt-3 text-[15px] font-semibold text-av-ink max-lg:hidden"
                                v-if="needsText"
                            >
                                @{{ needsText }}
                            </p>

                            <p class="mt-5 text-3xl font-extrabold max-lg:mt-2 max-lg:text-2xl">@{{ slide.price }}</p>
                        </div>

                        <button
                            type="button"
                            class="aq-button mt-5 w-full max-w-60 shrink-0 whitespace-nowrap max-lg:mt-0 max-lg:w-auto max-lg:px-6"
                            :disabled="! slide.isSaleable || isAdding"
                            @click="addToCart"
                        >
                            @{{ slide.isSaleable ? (hasAdded ? labels.added : labels.add) : labels.soldOut }}
                        </button>
                    </div>

                    <!-- Plant Picker -->
                    <div
                        class="col-span-3 flex items-center justify-center gap-3 max-lg:mt-5 max-md:justify-between max-md:gap-1.5"
                        role="group"
                        aria-label="@lang('aquascape::app.hero.choose')"
                    >
                        <button
                            type="button"
                            class="aq-round icon-arrow-left rtl:icon-arrow-right max-lg:hidden"
                            aria-label="@lang('aquascape::app.hero.previous')"
                            @click="show(current - 1)"
                        ></button>

                        <button
                            type="button"
                            class="h-16 w-16 cursor-pointer overflow-hidden rounded-full border-[3px] bg-white/55 p-1.5 transition max-lg:h-12 max-lg:w-12 max-lg:p-1"
                            v-for="(option, index) in slides"
                            :key="option.id"
                            :class="index === current ? 'border-av-brand bg-white' : 'border-transparent hover:bg-white'"
                            :aria-label="option.name"
                            :aria-pressed="index === current"
                            @click="show(index)"
                        >
                            <img
                                class="h-full w-full object-contain"
                                :src="option.image"
                                alt=""
                                width="64"
                                height="64"
                            >
                        </button>

                        <button
                            type="button"
                            class="aq-round icon-arrow-right rtl:icon-arrow-left max-lg:hidden"
                            aria-label="@lang('aquascape::app.hero.next')"
                            @click="show(current + 1)"
                        ></button>
                    </div>
                </div>

            </section>
        </script>

        <script type="module">
            app.component('v-plant-hero', {
                template: '#v-plant-hero-template',

                props: ['slides'],

                data() {
                    return {
                        current: 0,

                        canMove: false,

                        hasChanged: false,

                        water: { left: .255, right: .745, top: .3, bottom: .64 },

                        isAdding: false,

                        hasAdded: false,

                        swipeStart: null,

                        labels: {
                            add: @json(trans('aquascape::app.hero.add')),

                            added: @json(trans('aquascape::app.hero.added')),

                            soldOut: @json(trans('aquascape::app.hero.sold-out')),
                        },

                        co2Text: @json(trans('aquascape::app.card.co2')),


                        bubbles: [[4, 9, 15, 0], [13, 15, 21, 5], [27, 7, 13, 9], [46, 12, 18, 2], [61, 8, 16, 11], [78, 17, 23, 7], [89, 10, 14, 3], [96, 7, 19, 13]].map(([left, size, duration, delay]) => ({
                            left: `${left}%`,
                            width: `${size}px`,
                            height: `${size}px`,
                            animationDuration: `${duration}s`,
                            animationDelay: `-${delay}s`,
                        })),
                    };
                },

                computed: {
                    /**
                     * The plant on show.
                     */
                    slide() {
                        return this.slides[this.current];
                    },

                    /**
                     * The fish in the tank on show: tetras of one kind, changing from plant to plant.
                     */
                    fish() {
                        return [2, 4].includes(this.current)
                            ? [{ sheet: '{{ bagisto_asset('images/fish/ember.webp') }}', count: 7, scale: .78 }]
                            : [{ sheet: '{{ bagisto_asset('images/fish/neon.webp') }}', count: 6 }];
                    },

                    /**
                     * What the plant on show needs, in one line.
                     */
                    needsText() {
                        const { light_level: light, co2_need: co2 } = this.slide.needs;

                        return [
                            light && `${light.label} @lang('aquascape::app.tank.light')`,
                            co2 && this.co2Text.replace(':need', co2.label.toLowerCase()),
                        ].filter(Boolean).join(', ');
                    },
                },

                mounted() {
                    this.canMove = ! this.$motion.prefersStillness();

                    this.slides.forEach((slide) => {
                        new Image().src = slide.image;
                    });
                },

                methods: {
                    /**
                     * Bring a plant on, going round at either end, and startle its fish.
                     */
                    show(index) {
                        const next = (index + this.slides.length) % this.slides.length;

                        if (next === this.current) {
                            return;
                        }

                        this.current = next;

                        this.hasAdded = false;

                        this.hasChanged = true;
                    },

                    /**
                     * Note where a swipe begins.
                     */
                    startSwipe(event) {
                        this.swipeStart = event.clientX;
                    },

                    /**
                     * Change plant when the finger moved far enough sideways.
                     */
                    endSwipe(event) {
                        const distance = event.clientX - (this.swipeStart ?? event.clientX);

                        this.swipeStart = null;

                        if (Math.abs(distance) > 50) {
                            this.show(this.current + (distance < 0 ? 1 : -1));
                        }
                    },

                    /**
                     * Put the plant on show in the cart.
                     */
                    addToCart() {
                        this.isAdding = true;

                        this.$motion.flyToCart(this.$el.querySelector('.aq-vessel'));

                        this.$axios.post('{{ route('shop.api.checkout.cart.store') }}', {
                                quantity: 1,
                                product_id: this.slide.id,
                            })
                            .then((response) => {
                                if (! response.data.message) {
                                    this.$emitter.emit('add-flash', { type: 'warning', message: response.data.data.message });

                                    return;
                                }

                                this.hasAdded = true;

                                this.$emitter.emit('update-mini-cart', response.data.data);
                            })
                            .catch((error) => {
                                this.$emitter.emit('add-flash', { type: 'error', message: error.response.data.message });
                            })
                            .finally(() => {
                                this.isAdding = false;
                            });
                    },
                },
            });
        </script>
    @endPushOnce
@endif
