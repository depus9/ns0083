@inject('pictures', \AquaVault\Aquascape\Support\SectionPictures::class)

<section class="mx-auto max-w-[1400px] px-12 pt-24 max-lg:px-5 max-lg:pt-16">
    <div class="flex flex-wrap items-end justify-between gap-x-12 gap-y-3">
        <h2 class="aq-title">{{ $options['heading'] ?? '' }}</h2>

        <p class="max-w-100 text-lg text-av-muted max-lg:text-base">{{ $options['text'] ?? '' }}</p>
    </div>

    <div class="aq-places mt-9 flex h-[min(560px,62vh)] gap-4 max-md:mt-6 max-md:grid max-md:h-auto max-md:grid-cols-2 max-md:gap-3">
        @foreach ($options['places'] ?? [] as $index => $place)
            <a
                href="{{ url($place['link'] ?? '/search') }}"
                class="aq-place max-md:aspect-[4/5]"
            >
                <img
                    class="absolute left-1/2 top-0 h-full w-full min-w-[min(720px,150%)] -translate-x-1/2 object-cover"
                    src="{{ $pictures->url('places', $index, $place['image'] ?? null) }}"
                    alt=""
                    width="900"
                    height="900"
                    loading="lazy"
                >

                <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-av-brand-ink/85 to-transparent px-6 pb-5 pt-24 max-md:px-4 max-md:pb-4">
                    <span class="block whitespace-nowrap font-dmserif text-[34px] leading-tight max-lg:text-2xl">{{ $place['title'] ?? '' }}</span>

                    <span class="block whitespace-nowrap text-base text-white/90 max-md:text-sm">{{ $place['text'] ?? '' }}</span>
                </span>
            </a>
        @endforeach
    </div>
</section>
