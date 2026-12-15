@php
    $panelClass = 'group border-b border-av-line';

    $summaryClass = 'flex cursor-pointer list-none items-center gap-4 py-5 [&::-webkit-details-marker]:hidden';

    $iconClass = 'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-xl';

    $headingClass = 'flex-1 text-2xl font-extrabold tracking-tight text-av-ink max-md:text-xl';

    $chevronClass = 'icon-arrow-down text-2xl text-av-muted transition-transform group-open:rotate-180';
@endphp

<div class="border-t border-av-line">
    <!-- Description -->
    {!! view_render_event('bagisto.shop.products.view.description.before', ['product' => $product]) !!}

    <details
        class="{{ $panelClass }}"
        open
    >
        <summary class="{{ $summaryClass }}">
            <span class="icon-listing {{ $iconClass }} bg-av-primary text-white"></span>

            <h2 class="{{ $headingClass }}">
                @lang('shop::app.products.view.description')
            </h2>

            <span class="{{ $chevronClass }}"></span>
        </summary>

        <div class="pb-6 ltr:pl-15 rtl:pr-15 max-md:ltr:pl-0 max-md:rtl:pr-0">
            <div
                class="relative overflow-hidden"
                :class="{ 'max-h-60': isDescriptionLong && ! isDescriptionExpanded }"
            >
                <div ref="description">
                    <div
                        class="rich-text text-base leading-7 text-av-ink/85"
                        v-pre
                    >
                        {!! $product->description !!}
                    </div>
                </div>

                <div
                    class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-av-bg to-transparent"
                    v-if="isDescriptionLong && ! isDescriptionExpanded"
                ></div>
            </div>

            <button
                type="button"
                class="mt-3 flex items-center gap-1 text-[15px] font-bold text-av-ink underline underline-offset-4 hover:text-av-primary"
                v-if="isDescriptionLong"
                :aria-expanded="isDescriptionExpanded"
                @click="isDescriptionExpanded = ! isDescriptionExpanded"
            >
                <span v-if="isDescriptionExpanded">
                    @lang('aquavault::app.products.view.see-less')
                </span>

                <span v-else>
                    @lang('aquavault::app.products.view.see-more')
                </span>

                <span
                    class="icon-arrow-down text-lg transition-transform"
                    :class="{ 'rotate-180': isDescriptionExpanded }"
                ></span>
            </button>
        </div>
    </details>

    {!! view_render_event('bagisto.shop.products.view.description.after', ['product' => $product]) !!}

    <!-- Specifications -->
    <details class="{{ $panelClass }}">
        <summary class="{{ $summaryClass }}">
            <span class="icon-orders {{ $iconClass }} bg-av-primary-soft text-av-primary"></span>

            <h2 class="{{ $headingClass }}">
                @lang('aquavault::app.products.view.specifications')
            </h2>

            <span class="{{ $chevronClass }}"></span>
        </summary>

        <div class="pb-6 ltr:pl-15 rtl:pr-15 max-md:ltr:pl-0 max-md:rtl:pr-0">
            <dl
                class="overflow-hidden rounded-2xl border border-av-line bg-white text-[15px]"
                v-pre
            >
                <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-4 px-5 py-3 odd:bg-av-surface-2">
                    <dt class="font-semibold text-av-ink">
                        @lang('aquavault::app.products.view.sku-label')
                    </dt>

                    <dd class="wrap-anywhere text-av-muted">
                        {{ $product->sku }}
                    </dd>
                </div>

                @foreach ($attributeData as $customAttributeValue)
                    <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-4 px-5 py-3 odd:bg-av-surface-2">
                        <dt class="font-semibold text-av-ink">
                            {{ $customAttributeValue['label'] }}
                        </dt>

                        <dd class="wrap-anywhere text-av-muted">
                            @if ($customAttributeValue['type'] == 'file')
                                <a
                                    href="{{ Storage::url($product[$customAttributeValue['code']]) }}"
                                    class="inline-flex items-center gap-1 text-av-primary hover:underline"
                                    download="{{ $customAttributeValue['label'] }}"
                                >
                                    <span class="icon-download text-xl"></span>

                                    @lang('aquavault::app.products.view.download')
                                </a>
                            @elseif ($customAttributeValue['type'] == 'image')
                                <a
                                    href="{{ Storage::url($product[$customAttributeValue['code']]) }}"
                                    download="{{ $customAttributeValue['label'] }}"
                                >
                                    <img
                                        class="h-10 w-10 rounded-md object-cover"
                                        src="{{ Storage::url($customAttributeValue['value']) }}"
                                        alt="{{ $customAttributeValue['label'] }}"
                                    />
                                </a>
                            @else
                                {{ $customAttributeValue['value'] }}
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </details>

    <!-- Ratings and Reviews -->
    <details
        id="product-reviews"
        class="{{ $panelClass }} scroll-mt-40"
    >
        <summary class="{{ $summaryClass }}">
            <span class="icon-star {{ $iconClass }} bg-av-primary-soft text-av-primary"></span>

            <h2 class="{{ $headingClass }}">
                @lang('aquavault::app.products.view.reviews')
            </h2>

            @if ($totalRatings)
                <span class="rounded-full bg-av-surface-3 px-2.5 py-0.5 text-sm font-bold text-av-ink">
                    {{ $totalRatings }}
                </span>
            @endif

            <span class="{{ $chevronClass }}"></span>
        </summary>

        <div class="overflow-hidden pb-6 [&_.w-125]:max-w-full [&_.container]:max-w-none! [&_.container]:px-0! [&_h3]:font-[inherit]! [&_h3]:text-xl! [&_h3]:font-extrabold! [&_.h-119]:h-auto! [&_.h-119]:gap-3 [&_.h-119]:rounded-2xl [&_.h-119]:border [&_.h-119]:border-av-line [&_.h-119]:bg-white [&_.h-119]:py-8 [&_.h-119_img]:h-16! [&_.h-119_img]:w-16! [&_.h-119_p]:text-base! [&_.h-119_p]:text-av-muted">
            @include('shop::products.view.reviews')
        </div>
    </details>
</div>
