@inject('pictures', \AquaVault\Aquascape\Support\SectionPictures::class)

@php
    $rowId = 'aq-styles-row';
@endphp

<section class="overflow-hidden pt-24 max-lg:pt-16">
    <div class="mx-auto flex max-w-[1400px] items-end justify-between gap-8 px-12 max-lg:px-5">
        <div>
            <h2 class="aq-title">{{ $options['heading'] ?? '' }}</h2>

            <p class="mt-3 text-lg text-av-muted max-lg:text-base">{{ $options['text'] ?? '' }}</p>
        </div>

        <div class="flex gap-2 max-lg:hidden">
            @foreach (['previous' => ['icon-arrow-left', -1], 'next' => ['icon-arrow-right', 1]] as $key => [$icon, $direction])
                <button
                    type="button"
                    class="aq-round {{ $icon }} bg-av-surface-3! hover:bg-av-brand!"
                    aria-label="@lang('aquascape::app.styles.'.$key)"
                    aria-controls="{{ $rowId }}"
                    onclick="document.getElementById('{{ $rowId }}').scrollBy({ left: {{ $direction }} * innerWidth * .6, behavior: 'smooth' })"
                ></button>
            @endforeach
        </div>
    </div>

    <div
        id="{{ $rowId }}"
        class="scrollbar-hide mt-9 flex snap-x snap-mandatory gap-5 overflow-x-auto px-[max(48px,calc(50vw-652px))] pb-2 max-lg:mt-6 max-lg:gap-3 max-lg:px-5"
    >
        @foreach ($options['styles'] ?? [] as $index => $style)
            <a
                href="{{ url($style['link'] ?? '/search') }}"
                class="group w-[min(560px,78vw)] shrink-0 snap-center text-av-brand"
            >
                <span class="block aspect-[4/3] overflow-hidden rounded-[28px] max-lg:rounded-[20px]">
                    <img
                        class="h-full w-full scale-[1.14] object-cover"
                        src="{{ $pictures->url('styles', $index, $style['image'] ?? null) }}"
                        alt=""
                        width="1100"
                        height="820"
                        loading="lazy"
                        data-drift="{{ $index % 2 ? 46 : 26 }}"
                    >
                </span>

                <span class="mt-4 block font-dmserif text-[32px] leading-tight underline-offset-8 group-hover:underline group-hover:decoration-2 max-lg:text-2xl">{{ $style['title'] ?? '' }}</span>

                <span class="mt-1 block max-w-100 text-base text-av-muted">{{ $style['text'] ?? '' }}</span>
            </a>
        @endforeach
    </div>
</section>
