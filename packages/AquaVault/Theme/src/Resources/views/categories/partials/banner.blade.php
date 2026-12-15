@php
    $chips = app(\AquaVault\Theme\Support\CategoryChips::class)->for($category);

    $showsDescription = in_array($category->display_mode, [null, 'description_only', 'products_and_description'])
        && filled($category->description);
@endphp

<div class="container pt-5 max-md:pt-3">
    <section class="av-hero-water relative overflow-hidden rounded-[28px] px-10 py-9 text-white max-md:rounded-[20px] max-md:px-5 max-md:py-6">
        <!-- Breadcrumb -->
        <nav aria-label="@lang('aquavault::app.listing.breadcrumb')">
            <ol
                class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-white/70"
                v-pre
            >
                @foreach ($crumbs as $crumb)
                    @if (! $loop->last)
                        <li class="flex items-center gap-x-2">
                            <a
                                href="{{ $crumb['url'] }}"
                                class="transition hover:text-white"
                            >
                                {{ $crumb['title'] }}
                            </a>

                            <span
                                class="icon-arrow-right text-base rtl:icon-arrow-left"
                                role="presentation"
                            ></span>
                        </li>
                    @else
                        <li
                            class="font-medium text-white"
                            aria-current="page"
                        >
                            {{ $crumb['title'] }}
                        </li>
                    @endif
                @endforeach
            </ol>
        </nav>

        <!-- Title -->
        <h1
            class="mt-3 break-words text-[40px] font-extrabold leading-tight tracking-tight max-md:text-[28px]"
            v-pre
        >
            {{ $category->name }}
        </h1>

        {!! view_render_event('bagisto.shop.categories.view.description.before') !!}

        @if ($showsDescription)
            <div
                class="rich-text mt-2 max-w-2xl text-[15px] leading-relaxed text-white/80 max-md:text-sm [&_a]:text-white [&_a]:underline"
                v-pre
            >
                {!! $category->description !!}
            </div>
        @endif

        {!! view_render_event('bagisto.shop.categories.view.description.after') !!}

        <!-- Category Chips -->
        @if ($chips->isNotEmpty())
            <nav
                class="mt-6 max-md:-mx-5 max-md:mt-5"
                aria-label="@lang('aquavault::app.listing.shop-by-category')"
            >
                <ul class="scrollbar-hide flex flex-wrap gap-2.5 max-md:flex-nowrap max-md:overflow-x-auto max-md:px-5">
                    @foreach ($chips as $chip)
                        <li class="shrink-0">
                            <a
                                href="{{ $chip->url }}"
                                @class([
                                    'flex h-12 items-center gap-2.5 rounded-full py-1 text-sm font-semibold transition ltr:pl-1 ltr:pr-4 rtl:pl-4 rtl:pr-1',
                                    'bg-white text-av-brand' => $chip->id === $category->id,
                                    'bg-white/12 text-white hover:bg-white/20' => $chip->id !== $category->id,
                                ])
                                @if ($chip->id === $category->id)
                                    aria-current="page"
                                @endif
                            >
                                @if ($chip->logo_url)
                                    <img
                                        src="{{ $chip->logo_url }}"
                                        alt=""
                                        width="40"
                                        height="40"
                                        class="h-10 w-10 rounded-full bg-white object-cover"
                                        loading="lazy"
                                    />
                                @else
                                    <span
                                        class="flex h-10 w-10 items-center justify-center rounded-full bg-white/15 text-lg"
                                        role="presentation"
                                    >
                                        <span class="icon-grid-view"></span>
                                    </span>
                                @endif

                                {{ $chip->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </section>
</div>
