@php
    $chips = app(\AquaVault\Theme\Support\CategoryChips::class)->for($category);

    $showsDescription = in_array($category->display_mode, [null, 'description_only', 'products_and_description'])
        && filled($category->description);
@endphp

<div class="mx-auto max-w-[1400px] px-12 pb-8 pt-9 max-lg:px-5 max-lg:pb-5 max-lg:pt-4">
    <!-- Breadcrumb -->
    <nav aria-label="@lang('aquavault::app.listing.breadcrumb')">
        <ol
            class="flex flex-wrap items-center gap-x-2.5 text-[15px] text-av-muted"
            v-pre
        >
            @foreach ($crumbs as $crumb)
                <li
                    class="flex items-center gap-x-2.5"
                    @if ($loop->last)
                        aria-current="page"
                    @endif
                >
                    @if ($crumb['url'])
                        <a
                            href="{{ $crumb['url'] }}"
                            class="underline-offset-4 hover:text-av-brand hover:underline"
                        >
                            {{ $crumb['title'] }}
                        </a>

                        <span aria-hidden="true">/</span>
                    @else
                        {{ $crumb['title'] }}
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>

    <div class="mt-2 flex items-end justify-between gap-x-16 gap-y-2 max-lg:flex-col max-lg:items-start">
        <h1
            class="aq-title wrap-anywhere text-[clamp(42px,6vw,84px)]"
            v-pre
        >
            {{ $category->name }}
        </h1>

        {!! view_render_event('bagisto.shop.categories.view.description.before') !!}

        @if ($showsDescription)
            <div
                class="rich-text max-w-110 pb-2 text-lg leading-relaxed text-av-muted max-lg:line-clamp-3 max-lg:text-base"
                v-pre
            >
                {!! $category->description !!}
            </div>
        @endif

        {!! view_render_event('bagisto.shop.categories.view.description.after') !!}
    </div>

    <!-- Neighbouring Categories -->
    @if ($chips->count() > 1)
        <nav
            class="scrollbar-hide mt-6 flex gap-7 overflow-x-auto border-b border-av-line max-lg:-mx-5 max-lg:mt-4 max-lg:gap-5 max-lg:px-5"
            aria-label="@lang('aquavault::app.listing.shop-by-category')"
            v-pre
        >
            @foreach ($chips as $chip)
                <a
                    href="{{ $chip->url }}"
                    @class([
                        'shrink-0 whitespace-nowrap border-b-[3px] pb-3 text-base font-bold transition-colors',
                        'border-av-accent text-av-brand' => $chip->id === $category->id,
                        'border-transparent text-av-muted hover:text-av-brand' => $chip->id !== $category->id,
                    ])
                    @if ($chip->id === $category->id)
                        aria-current="page"
                    @endif
                >
                    {{ $chip->name }}
                </a>
            @endforeach
        </nav>
    @endif
</div>
