@inject('pictures', \AquaVault\Aquascape\Support\SectionPictures::class)

@php
    $steps = collect($options['steps'] ?? [])
        ->values()
        ->map(fn ($step, $index) => [
            'title' => $step['title'] ?? '',
            'text' => $step['text'] ?? '',
            'image' => $pictures->url('builder', $index, $step['image'] ?? null),
            'link' => filled($step['link'] ?? null) ? url($step['link']) : '',
            'linkLabel' => $step['link_label'] ?? '',
            'hasFish' => $index === 4 && blank($step['image'] ?? null),
        ]);
@endphp

@if ($steps->isNotEmpty())
    <v-tank-builder :steps="{{ $steps->toJson() }}">
        <div class="mt-24 h-svh bg-[#dfe0d9]"></div>
    </v-tank-builder>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-tank-builder-template"
        >
            <section
                class="relative mt-24 max-lg:mt-16"
                :style="{ height: isPinned ? `${100 + steps.length * 62}svh` : 'auto' }"
            >
                <div
                    class="overflow-hidden bg-[#dcddd6]"
                    :class="isPinned ? 'sticky top-0 h-svh' : ''"
                >
                    <!-- Tank -->
                    <div class="absolute inset-0 max-lg:bottom-auto max-lg:h-[52svh]">
                        <img
                            class="absolute inset-0 h-full w-full object-cover object-[62%_60%] transition-opacity duration-700 max-lg:object-[33%_50%]"
                            v-for="(step, index) in steps"
                            :key="step.image"
                            :src="step.image"
                            :style="{ opacity: index <= current ? 1 : 0 }"
                            alt=""
                            width="2000"
                            height="1000"
                            loading="lazy"
                        >

                        <!-- Living Fish In The Finished Tank -->
                        <div
                            class="absolute inset-0 transition-opacity duration-700"
                            :style="{ opacity: hasFish ? 1 : 0 }"
                            v-if="hasLivingTank"
                        >
                            <v-shoal
                                :fish="fish"
                                :water="water"
                                :size=".115"
                            >
                                <img
                                    class="absolute inset-0 h-full w-full object-cover object-[62%_60%] max-lg:object-[33%_50%]"
                                    src="{{ bagisto_asset('images/tank/plants-front.webp') }}"
                                    alt=""
                                    width="2000"
                                    height="1000"
                                    loading="lazy"
                                >
                            </v-shoal>
                        </div>
                    </div>

                    <!-- Steps -->
                    <div class="relative mx-auto flex h-full max-w-[1400px] items-center justify-end px-12 max-lg:items-end max-lg:px-0">
                        <div class="w-105 rounded-[32px] bg-white p-9 max-lg:min-h-[50svh] max-lg:w-full max-lg:rounded-b-none max-lg:rounded-t-[28px] max-lg:px-5 max-lg:pb-20 max-lg:pt-5">
                            <h2 class="font-dmserif text-[34px] leading-[1.08] text-av-brand max-lg:text-[28px]">
                                {{ $options['heading'] ?? '' }}
                            </h2>

                            <ol class="mt-5 max-lg:mt-3">
                                <li
                                    class="border-t border-av-line"
                                    v-for="(step, index) in steps"
                                >
                                    <button
                                        type="button"
                                        class="group flex w-full cursor-pointer items-center gap-3 py-2.5 text-left text-lg font-bold transition-colors max-lg:py-2 max-lg:text-base"
                                        :class="index === current ? 'text-av-brand' : 'text-av-muted hover:text-av-brand'"
                                        :aria-expanded="isOpen(index)"
                                        @click="toggle(index)"
                                    >
                                        <span class="w-4 font-dmserif font-normal">@{{ index + 1 }}</span>

                                        <span class="flex-1">@{{ step.title }}</span>

                                        <span
                                            class="aq-step-arrow icon-arrow-down"
                                            :class="{ 'is-open': isOpen(index), 'is-hinting': index === 1 && current === 0 }"
                                            role="presentation"
                                        ></span>
                                    </button>

                                    <div
                                        class="grid transition-[grid-template-rows] duration-500"
                                        :style="{ gridTemplateRows: isOpen(index) ? '1fr' : '0fr' }"
                                        :inert="! isOpen(index)"
                                    >
                                        <div class="overflow-hidden pl-7">
                                            <p class="text-base leading-relaxed text-av-ink max-lg:text-[15px]">@{{ step.text }}</p>

                                            <a
                                                class="aq-link mb-4 mt-2 inline-block"
                                                :href="step.link"
                                                v-if="step.link"
                                            >
                                                @{{ step.linkLabel }}
                                            </a>

                                            <span
                                                class="block h-4"
                                                v-else
                                            ></span>
                                        </div>
                                    </div>
                                </li>
                            </ol>

                        </div>
                    </div>
                </div>
            </section>
        </script>

        <script type="module">
            app.component('v-tank-builder', {
                template: '#v-tank-builder-template',

                props: ['steps'],

                data() {
                    return {
                        current: 0,

                        isPinned: true,

                        water: { left: .225, right: .585, top: .35, bottom: .64 },

                        fish: [
                            { sheet: '{{ bagisto_asset('images/fish/neon.webp') }}', count: 10 },
                            { sheet: '{{ bagisto_asset('images/fish/ember.webp') }}', count: 6, scale: .75 },
                        ],

                        isFolded: false,
                    };
                },

                computed: {
                    /**
                     * Whether the last picture is the theme's own, which has living fish.
                     */
                    hasLivingTank() {
                        return this.steps.some((step) => step.hasFish);
                    },

                    /**
                     * Whether the step on show is the one with fish.
                     */
                    hasFish() {
                        return this.steps[this.current].hasFish;
                    },
                },

                watch: {
                    current() {
                        this.isFolded = false;
                    },
                },

                mounted() {
                    this.isPinned = ! this.$motion.prefersStillness();

                    if (! this.isPinned) {
                        this.current = this.steps.length - 1;

                        return;
                    }

                    window.addEventListener('scroll', this.follow, { passive: true });

                    this.follow();
                },

                beforeUnmount() {
                    window.removeEventListener('scroll', this.follow);
                },

                methods: {
                    /**
                     * Whether a step's text is showing.
                     */
                    isOpen(index) {
                        return index === this.current && ! this.isFolded;
                    },

                    /**
                     * Open a step, or fold the open one away.
                     */
                    toggle(index) {
                        if (index === this.current) {
                            this.isFolded = ! this.isFolded;

                            return;
                        }

                        this.goTo(index);
                    },

                    /**
                     * Show the step that matches how far the pinned section has been scrolled.
                     */
                    follow() {
                        const box = this.$el.getBoundingClientRect();

                        const distance = box.height - window.innerHeight;

                        const progress = Math.min(Math.max(-box.top / distance, 0), 0.999);

                        this.current = Math.floor(progress * this.steps.length);
                    },

                    /**
                     * Jump to a step, scrolling to where the pinned section shows it.
                     */
                    goTo(index) {
                        if (! this.isPinned) {
                            this.current = index;

                            return;
                        }

                        const box = this.$el.getBoundingClientRect();

                        window.scrollTo({
                            top: window.scrollY + box.top + (box.height - window.innerHeight) * ((index + 0.5) / this.steps.length),
                            behavior: 'smooth',
                        });
                    },
                },
            });
        </script>
    @endPushOnce
@endif
