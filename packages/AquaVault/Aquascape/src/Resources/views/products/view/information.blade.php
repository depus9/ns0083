@php
    $facts = $attributeData->reject(fn ($item) => in_array($item['code'], \AquaVault\Aquascape\Support\PlantFacts::NEEDS));
@endphp

<!-- Description -->
<div>
    {!! view_render_event('bagisto.shop.products.view.description.before', ['product' => $product]) !!}

    <h2 class="aq-title mb-4 text-[clamp(27px,2.4vw,36px)]">
        @lang($isPlant ? 'aquascape::app.product.about' : 'aquascape::app.product.about-other')
    </h2>

    <div
        class="relative overflow-hidden"
        :class="{ 'max-h-60': isDescriptionLong && ! isDescriptionExpanded }"
    >
        <div ref="description">
            <div
                class="rich-text text-lg leading-relaxed text-av-ink"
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

    {!! view_render_event('bagisto.shop.products.view.description.after', ['product' => $product]) !!}
</div>

<!-- Facts And Delivery -->
<div>
    <h2 class="aq-title mb-4 text-[clamp(27px,2.4vw,36px)]">@lang('aquascape::app.product.facts')</h2>

    <dl
        class="divide-y divide-av-line text-[17px]"
        v-pre
    >
        @foreach ($facts as $customAttributeValue)
            <div class="flex justify-between gap-6 py-3">
                <dt class="text-av-muted">{{ $customAttributeValue['label'] }}</dt>

                <dd class="wrap-anywhere text-right font-bold text-av-brand">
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

        <div class="flex justify-between gap-6 py-3">
            <dt class="text-av-muted">@lang('aquavault::app.products.view.sku-label')</dt>

            <dd class="wrap-anywhere text-right font-bold text-av-brand">{{ $product->sku }}</dd>
        </div>
    </dl>

    <h2 class="aq-title mb-4 mt-14 text-[clamp(27px,2.4vw,36px)] max-lg:mt-11">@lang('aquascape::app.product.delivery')</h2>

    <ul class="grid gap-3 text-[17px] text-av-ink">
        @foreach (['delivery', 'dispatch', 'guarantee'] as $item)
            <li>
                <strong class="text-av-brand">@lang('aquascape::app.product.delivery-points.'.$item.'-title').</strong>

                @lang('aquascape::app.product.delivery-points.'.$item.'-text')
            </li>
        @endforeach
    </ul>
</div>
