@php
    $slides = collect($options['slides'] ?? [])
        ->filter(fn ($slide) => is_array($slide) && filled($slide['image'] ?? null))
        ->map(fn ($slide) => [
            'url'       => bagisto_theme_storage()->url($slide['image']),
            'badge'     => (string) ($slide['badge'] ?? ''),
            'caption'   => (string) ($slide['caption'] ?? ''),
            'highlight' => (string) ($slide['highlight'] ?? ''),
            'link'      => filled($slide['link'] ?? null) ? url($slide['link']) : null,
        ])
        ->values();

    if ($slides->isEmpty()) {
        $slides = collect(range(1, 3))->map(fn ($number) => [
            'url'       => bagisto_asset('images/hero/slide-'.$number.'.svg'),
            'badge'     => trans('aquavault::app.sections.hero.default-slides.'.$number.'.badge'),
            'caption'   => trans('aquavault::app.sections.hero.default-slides.'.$number.'.caption'),
            'highlight' => trans('aquavault::app.sections.hero.default-slides.'.$number.'.highlight'),
            'link'      => null,
        ]);
    }

    $firstSlide = $slides->first();

    $backgroundUrl = bagisto_theme_storage()->url($options['background_image'] ?? null);

    $buttons = collect(['primary', 'secondary'])
        ->filter(fn ($button) => filled($options[$button.'_button_label'] ?? null))
        ->mapWithKeys(fn ($button) => [$button => [
            'label' => $options[$button.'_button_label'],
            'link'  => filled($options[$button.'_button_link'] ?? null) ? url($options[$button.'_button_link']) : route('shop.search.index'),
        ]]);

    $highlights = collect($options['highlights'] ?? [])
        ->filter(fn ($highlight) => is_array($highlight) && filled($highlight['title'] ?? null))
        ->take(3);

    $categoryCount = (int) ($options['category_count'] ?? \AquaVault\Theme\Sections\Hero::DEFAULT_CATEGORY_COUNT);

    $shortcutCategories = $categoryCount > 0
        ? collect(app(\AquaVault\Theme\Support\CarouselData::class)->categories(route('shop.api.categories.index', [
            'parent_id' => core()->getCurrentChannel()->root_category_id,
            'sort'      => 'asc',
            'limit'     => $categoryCount,
        ])))->take($categoryCount)
        : collect();
@endphp

<section
    class="av-hero-water relative overflow-hidden bg-cover bg-center text-white"
    @if ($backgroundUrl)
        style="background-image: url('{{ $backgroundUrl }}')"
    @endif
>
    @if ($backgroundUrl)
        <div
            class="absolute inset-0 bg-linear-to-r from-av-brand via-av-brand/85 to-av-brand/40 rtl:bg-linear-to-l"
            aria-hidden="true"
        ></div>
    @endif

    <v-av-hero-water></v-av-hero-water>

    <div class="container relative grid items-center gap-12 pt-16 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)] max-lg:gap-10 max-md:pt-10 {{ $shortcutCategories->isNotEmpty() ? 'pb-36 max-md:pb-32' : 'pb-28 max-md:pb-20' }}">
        <!-- Text -->
        <div>
            @if (filled($options['eyebrow'] ?? null))
                <p class="inline-flex items-center gap-2.5 text-[13px] font-bold uppercase tracking-[.12em] text-[#ffd2d8]">
                    <span
                        class="h-2 w-2 rounded-full bg-av-accent shadow-[0_0_0_4px_rgb(200_16_46/.3)]"
                        aria-hidden="true"
                    ></span>

                    {{ $options['eyebrow'] }}
                </p>
            @endif

            @if (
                filled($options['heading'] ?? null)
                || filled($options['heading_highlight'] ?? null)
            )
                <h2 class="mt-5 max-w-155 text-[60px] font-extrabold leading-[1.02] tracking-tight max-xl:text-5xl max-md:text-[38px]">
                    {{ $options['heading'] ?? '' }}

                    @if (filled($options['heading_highlight'] ?? null))
                        <span class="block text-[#9fc0ff]">{{ $options['heading_highlight'] }}</span>
                    @endif
                </h2>
            @endif

            @if (filled($options['text'] ?? null))
                <p class="mt-5 max-w-130 text-lg leading-relaxed text-white/80 max-md:text-base">
                    {!! nl2br(e($options['text'])) !!}
                </p>
            @endif

            @if ($buttons->isNotEmpty())
                <div class="mt-8 flex flex-wrap gap-3">
                    @if ($buttons->has('primary'))
                        <a
                            href="{{ $buttons['primary']['link'] }}"
                            class="inline-flex items-center gap-2 rounded-full bg-av-accent px-7 py-3.5 font-bold text-white transition hover:bg-[#a50d26]"
                        >
                            {{ $buttons['primary']['label'] }}

                            <span
                                class="icon-arrow-right text-xl rtl:icon-arrow-left"
                                role="presentation"
                            ></span>
                        </a>
                    @endif

                    @if ($buttons->has('secondary'))
                        <a
                            href="{{ $buttons['secondary']['link'] }}"
                            class="inline-flex items-center gap-2 rounded-full border-[1.5px] border-white/40 bg-white/10 px-7 py-3.5 font-bold text-white transition hover:bg-white/20"
                        >
                            {{ $buttons['secondary']['label'] }}
                        </a>
                    @endif
                </div>
            @endif

            @if ($highlights->isNotEmpty())
                <dl class="mt-10 flex flex-wrap gap-x-9 gap-y-5 max-md:mt-8 max-md:gap-x-6">
                    @foreach ($highlights as $highlight)
                        <div class="flex flex-col-reverse">
                            <dd class="text-[13px] text-white/70">
                                {{ $highlight['text'] ?? '' }}
                            </dd>

                            <dt class="text-2xl font-extrabold tracking-tight max-md:text-xl">
                                {{ $highlight['title'] }}
                            </dt>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>

        <!-- Slides -->
        <v-av-hero-slider :slides="{{ json_encode($slides) }}">
            <div class="relative mx-auto w-full max-w-130 max-md:max-w-80 lg:ltr:mr-0 lg:rtl:ml-0">
                <div class="av-hero-porthole">
                    <img
                        src="{{ $firstSlide['url'] }}"
                        class="h-full w-full object-cover"
                        alt="{{ $firstSlide['caption'] ?: $firstSlide['badge'] }}"
                        fetchpriority="high"
                    >
                </div>
            </div>
        </v-av-hero-slider>
    </div>

    <svg
        class="absolute inset-x-0 -bottom-px h-22 w-full max-md:h-12"
        viewBox="0 0 1440 90"
        preserveAspectRatio="none"
        aria-hidden="true"
    >
        <path
            d="M0 50 C 240 10, 480 90, 720 50 S 1200 10, 1440 50 V90 H0Z"
            class="fill-av-bg"
        />
    </svg>
</section>

@if ($shortcutCategories->isNotEmpty())
    <!-- Category Shortcuts -->
    <nav
        class="container relative z-[1] -mt-23 max-md:-mt-20"
        aria-label="@lang('aquavault::app.sections.hero.shortcuts')"
    >
        <ul class="grid grid-cols-[repeat(auto-fit,minmax(190px,1fr))] gap-4 max-md:-mx-6 max-md:flex max-md:snap-x max-md:overflow-x-auto max-md:px-6 max-md:pb-2 max-md:scrollbar-hide">
            @foreach ($shortcutCategories as $category)
                <li class="max-md:w-56 max-md:shrink-0 max-md:snap-start">
                    <a
                        href="{{ url($category['slug']) }}"
                        class="group flex items-center gap-3.5 rounded-[18px] border border-av-line bg-white p-3 text-av-ink shadow-[0_18px_40px_-24px_rgb(20_18_58/.35)] transition hover:-translate-y-0.5 hover:border-av-primary/40"
                    >
                        <img
                            src="{{ $category['logo']['small_image_url'] ?? product_image()->getPlaceholderUrl('small') }}"
                            class="h-14 w-14 shrink-0 rounded-[14px] bg-av-primary-soft object-cover"
                            width="56"
                            height="56"
                            alt=""
                            loading="lazy"
                        >

                        <span class="min-w-0">
                            <span class="block truncate font-bold">
                                {{ $category['name'] }}
                            </span>

                            <span class="mt-0.5 flex items-center gap-1 text-xs font-semibold text-av-primary">
                                @lang('aquavault::app.sections.hero.shop-category')

                                <span
                                    class="icon-arrow-right text-sm transition group-hover:translate-x-0.5 rtl:icon-arrow-left"
                                    role="presentation"
                                ></span>
                            </span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif

<x-shop::layouts.services placement="hero" />

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-av-hero-water-template"
    >
        <div
            class="av-hero-water-fx"
            aria-hidden="true"
        >
            <div class="av-hero-water-caustics"></div>

            <canvas
                class="absolute inset-0 h-full w-full blur-[1.5px]"
                ref="canvas"
            ></canvas>
        </div>
    </script>

    <script type="module">
        app.component('v-av-hero-water', {
            template: '#v-av-hero-water-template',

            created() {
                this.cellSize = 3;

                this.damping = 0.982;

                this.frame = null;

                this.ambientTimer = null;

                this.isVisible = true;

                this.lastPoint = null;
            },

            mounted() {
                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    return;
                }

                this.host = this.$el.parentElement;

                this.context = this.$refs.canvas.getContext('2d');

                this.resize();

                this.resizeObserver = new ResizeObserver(() => this.resize());

                this.resizeObserver.observe(this.host);

                this.visibilityObserver = new IntersectionObserver(([entry]) => {
                    this.isVisible = entry.isIntersecting;
                });

                this.visibilityObserver.observe(this.host);

                this.host.addEventListener('pointermove', this.onPointerMove, { passive: true });

                this.host.addEventListener('pointerdown', this.onPointerDown, { passive: true });

                this.host.addEventListener('pointerleave', this.onPointerLeave, { passive: true });

                this.ambientTimer = setInterval(this.dropAmbient, 2600);
            },

            beforeUnmount() {
                clearInterval(this.ambientTimer);

                cancelAnimationFrame(this.frame);

                this.resizeObserver?.disconnect();

                this.visibilityObserver?.disconnect();

                this.host?.removeEventListener('pointermove', this.onPointerMove);

                this.host?.removeEventListener('pointerdown', this.onPointerDown);

                this.host?.removeEventListener('pointerleave', this.onPointerLeave);
            },

            methods: {
                /**
                 * Size the water grid to the hero, one cell per few pixels; the canvas is stretched smoothly over it.
                 */
                resize() {
                    const { width, height } = this.host.getBoundingClientRect();

                    this.columns = Math.max(Math.ceil(width / this.cellSize), 3);

                    this.rows = Math.max(Math.ceil(height / this.cellSize), 3);

                    this.current = new Float32Array(this.columns * this.rows);

                    this.previous = new Float32Array(this.columns * this.rows);

                    this.$refs.canvas.width = this.columns;

                    this.$refs.canvas.height = this.rows;

                    this.image = this.context.createImageData(this.columns, this.rows);
                },

                /**
                 * Turn a pointer event into a grid position.
                 */
                gridPoint(event) {
                    const rect = this.host.getBoundingClientRect();

                    return {
                        x: (event.clientX - rect.left) / this.cellSize,
                        y: (event.clientY - rect.top) / this.cellSize,
                    };
                },

                /**
                 * Disturb the water along the pointer's path, so a fast stroke leaves a continuous wake.
                 */
                onPointerMove(event) {
                    const point = this.gridPoint(event);

                    const from = this.lastPoint ?? point;

                    const steps = Math.min(Math.ceil(Math.hypot(point.x - from.x, point.y - from.y) / 2), 12);

                    for (let step = 1; step <= steps; step++) {
                        this.drop(
                            from.x + (point.x - from.x) * (step / steps),
                            from.y + (point.y - from.y) * (step / steps),
                            4,
                            45 / steps,
                        );
                    }

                    this.lastPoint = point;
                },

                /**
                 * Drop a heavier splash where the hero is clicked or tapped.
                 */
                onPointerDown(event) {
                    const point = this.gridPoint(event);

                    this.drop(point.x, point.y, 8, 320);
                },

                /**
                 * Forget the pointer's last position once it leaves the hero.
                 */
                onPointerLeave() {
                    this.lastPoint = null;
                },

                /**
                 * Let a gentle drop fall somewhere on its own while the hero is on screen.
                 */
                dropAmbient() {
                    if (
                        ! this.isVisible
                        || document.hidden
                    ) {
                        return;
                    }

                    this.drop(Math.random() * this.columns, Math.random() * this.rows * 0.85, 6, 160);
                },

                /**
                 * Press a smooth dent into the water at a grid position.
                 */
                drop(x, y, radius, strength) {
                    const left = Math.max(Math.floor(x - radius), 1);

                    const right = Math.min(Math.ceil(x + radius), this.columns - 2);

                    const top = Math.max(Math.floor(y - radius), 1);

                    const bottom = Math.min(Math.ceil(y + radius), this.rows - 2);

                    for (let row = top; row <= bottom; row++) {
                        for (let column = left; column <= right; column++) {
                            const distance = Math.hypot(column - x, row - y);

                            if (distance < radius) {
                                this.current[row * this.columns + column] -= strength * (0.5 + 0.5 * Math.cos(Math.PI * distance / radius)) / radius;
                            }
                        }
                    }

                    this.requestFrame();
                },

                /**
                 * Schedule one frame, unless one is already waiting.
                 */
                requestFrame() {
                    if (! this.frame) {
                        this.frame = requestAnimationFrame(this.tick);
                    }
                },

                /**
                 * Advance the waves one step and draw them, carrying on only while the water still moves.
                 */
                tick() {
                    this.frame = null;

                    const energy = this.step();

                    this.render();

                    if (energy > 0.02) {
                        this.requestFrame();
                    } else {
                        this.context.clearRect(0, 0, this.columns, this.rows);
                    }
                },

                /**
                 * Spread each cell's height to its neighbours and let it settle, returning the largest height left.
                 */
                step() {
                    const columns = this.columns;

                    const current = this.current;

                    const previous = this.previous;

                    let energy = 0;

                    for (let row = 1; row < this.rows - 1; row++) {
                        for (let column = 1; column < columns - 1; column++) {
                            const index = row * columns + column;

                            const height = ((current[index - 1] + current[index + 1] + current[index - columns] + current[index + columns]) / 2 - previous[index]) * this.damping;

                            previous[index] = height;

                            energy = Math.max(energy, Math.abs(height));
                        }
                    }

                    this.current = previous;

                    this.previous = current;

                    return energy;
                },

                /**
                 * Light the surface from the top left: slopes facing the light shine, slopes facing away darken.
                 */
                render() {
                    const columns = this.columns;

                    const heights = this.current;

                    const pixels = this.image.data;

                    pixels.fill(0);

                    for (let row = 1; row < this.rows - 1; row++) {
                        for (let column = 1; column < columns - 1; column++) {
                            const index = row * columns + column;

                            const slope = (heights[index - 1] - heights[index + 1]) * 0.55 + (heights[index - columns] - heights[index + columns]) * 0.85;

                            const offset = index * 4;

                            if (slope > 0) {
                                pixels[offset] = 228;
                                pixels[offset + 1] = 238;
                                pixels[offset + 2] = 255;
                                pixels[offset + 3] = Math.min(slope * slope * 0.9 + slope * 4, 130);
                            } else {
                                pixels[offset] = 4;
                                pixels[offset + 1] = 10;
                                pixels[offset + 2] = 48;
                                pixels[offset + 3] = Math.min(-slope * 4.5, 80);
                            }
                        }
                    }

                    this.context.putImageData(this.image, 0, 0);
                },
            },
        });
    </script>

    <script
        type="text/x-template"
        id="v-av-hero-slider-template"
    >
        <div
            class="relative mx-auto w-full max-w-130 max-md:max-w-80 lg:ltr:mr-0 lg:rtl:ml-0"
            role="region"
            aria-roledescription="carousel"
            aria-label="@lang('aquavault::app.sections.hero.carousel')"
            @mouseenter="stop"
            @mouseleave="start"
            @focusin="stop"
            @focusout="start"
        >
            <div class="av-hero-porthole">
                <div
                    class="flex h-full transition-transform duration-700 ease-out"
                    :style="{ transform: 'translateX(' + (isRtl ? 100 : -100) * currentIndex + '%)' }"
                >
                    <component
                        :is="slide.link ? 'a' : 'div'"
                        class="relative h-full w-full shrink-0"
                        v-for="(slide, index) in slides"
                        :key="index"
                        :href="slide.link || undefined"
                        :aria-hidden="index !== currentIndex"
                        :tabindex="slide.link && index === currentIndex ? 0 : -1"
                        role="group"
                        aria-roledescription="slide"
                    >
                        <img
                            :src="slide.url"
                            class="h-full w-full object-cover"
                            :alt="slide.caption || slide.badge"
                            :loading="index === 0 ? 'eager' : 'lazy'"
                        >
                    </component>
                </div>
            </div>

            <transition
                enter-from-class="opacity-0 translate-y-2"
                leave-to-class="opacity-0"
                enter-active-class="transition duration-500"
                leave-active-class="transition duration-200"
                mode="out-in"
            >
                <p
                    class="av-hero-bubble top-[12%] max-md:hidden ltr:-left-4 rtl:-right-4"
                    :key="'badge-' + currentIndex"
                    v-if="current.badge"
                >
                    <span class="av-icon-tile h-9 w-9 rounded-[10px] text-xl">
                        <span
                            class="icon-star-fill"
                            role="presentation"
                        ></span>
                    </span>

                    @{{ current.badge }}
                </p>
            </transition>

            <transition
                enter-from-class="opacity-0 translate-y-2"
                leave-to-class="opacity-0"
                enter-active-class="transition duration-500"
                leave-active-class="transition duration-200"
                mode="out-in"
            >
                <p
                    class="av-hero-bubble bottom-[10%] ltr:right-0 rtl:left-0 max-md:bottom-2"
                    :key="'caption-' + currentIndex"
                    v-if="current.caption || current.highlight"
                >
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] bg-[#fde8ec] text-xl text-av-accent">
                        <span
                            class="icon-support"
                            role="presentation"
                        ></span>
                    </span>

                    <span>
                        <span
                            class="block font-bold"
                            v-if="current.highlight"
                        >
                            @{{ current.highlight }}
                        </span>

                        <span
                            class="block text-xs font-medium text-av-muted"
                            v-if="current.caption"
                        >
                            @{{ current.caption }}
                        </span>
                    </span>
                </p>
            </transition>

            <div
                class="mt-5 flex items-center justify-center gap-1.5"
                v-if="slides.length > 1"
            >
                <button
                    type="button"
                    class="h-1.5 cursor-pointer rounded-full transition-all duration-300"
                    :class="index === currentIndex ? 'w-10 bg-white' : 'w-5 bg-white/40 hover:bg-white/70'"
                    v-for="(slide, index) in slides"
                    :key="index"
                    :aria-label="slideLabel(index)"
                    :aria-current="index === currentIndex"
                    @click="show(index)"
                ></button>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-av-hero-slider', {
            template: '#v-av-hero-slider-template',

            props: ['slides'],

            data() {
                return {
                    currentIndex: 0,

                    timer: null,

                    isRtl: document.documentElement.dir === 'rtl',

                    slideLabelTemplate: @json(trans('aquavault::app.sections.hero.show-slide')),
                };
            },

            computed: {
                /**
                 * The slide on show, whose badge and caption float beside the porthole.
                 */
                current() {
                    return this.slides[this.currentIndex] ?? {};
                },
            },

            mounted() {
                this.start();
            },

            beforeUnmount() {
                this.stop();
            },

            methods: {
                /**
                 * Rotate the slides on a timer, unless there is one slide or the visitor prefers reduced motion.
                 */
                start() {
                    this.stop();

                    if (
                        this.slides.length < 2
                        || window.matchMedia('(prefers-reduced-motion: reduce)').matches
                    ) {
                        return;
                    }

                    this.timer = setInterval(() => {
                        this.currentIndex = (this.currentIndex + 1) % this.slides.length;
                    }, 6000);
                },

                /**
                 * Stop rotating the slides.
                 */
                stop() {
                    clearInterval(this.timer);

                    this.timer = null;
                },

                /**
                 * Move to the chosen slide.
                 */
                show(index) {
                    this.currentIndex = index;
                },

                /**
                 * Get the accessible label of a slide's dot.
                 */
                slideLabel(index) {
                    return this.slideLabelTemplate.replace(':number', index + 1);
                },
            },
        });
    </script>
@endPushOnce
