@php
    $channel = core()->getCurrentChannel();
@endphp

<!-- SEO Meta Content -->
@push ('meta')
    <meta
        name="title"
        content="{{ $channel->home_seo['meta_title'] ?? '' }}"
    />

    <meta
        name="description"
        content="{{ $channel->home_seo['meta_description'] ?? '' }}"
    />

    <meta
        name="keywords"
        content="{{ $channel->home_seo['meta_keywords'] ?? '' }}"
    />
@endPush

@push ('scripts')
    @if (! empty($categories))
        <script>
            localStorage.setItem('categories:{{ $channel->code }}:{{ app()->getLocale() }}', JSON.stringify(@json($categories)));
        </script>
    @endif
@endPush

@php
    $ownSections = [
        \AquaVault\Aquascape\Sections\PlantHero::CODE => 'hero',
        \AquaVault\Aquascape\Sections\PlantPlaces::CODE => 'places',
        \AquaVault\Aquascape\Sections\TankBuilder::CODE => 'builder',
        \AquaVault\Aquascape\Sections\TankStyles::CODE => 'styles',
    ];
@endphp

<x-shop::layouts>
    <!-- Page Title -->
    <x-slot:title>
        {{ $channel->home_seo['meta_title'] ?? '' }}
    </x-slot>

    <!-- Storefront Sections -->
    @foreach ($sections as $section)
        @php
            $data = $section->getTypeInstance()?->sanitize((array) $section->options) ?? (array) $section->options;

            $marks = ($preview ?? false)
                && ! $section->getTypeInstance()?->rendersInLayout();
        @endphp

        @if ($marks)
            <div
                data-section-id="{{ $section->id }}"
                data-section-name="{{ $section->name }}"
            >
        @endif

        @if (isset($ownSections[$section->type]))
            @include('aquascape::home.sections.'.$ownSections[$section->type], ['options' => $data])
        @elseif ($section->type === \Webkul\Theme\Enums\SectionTypeEnum::IMAGE_CAROUSEL->value)
            <x-shop::carousel
                :options="$data"
                aria-label="{{ trans('shop::app.home.index.image-carousel') }}"
            />
        @elseif ($section->type === \Webkul\Theme\Enums\SectionTypeEnum::STATIC_CONTENT->value)
            @if (! empty($data['css']))
                @push ('styles')
                    <style>
                        {!! bagisto_theme_storage()->resolveMarkup($data['css']) !!}
                    </style>
                @endpush
            @endif

            @if (! empty($data['html']))
                {!! bagisto_theme_storage()->resolveMarkup($data['html']) !!}
            @endif
        @elseif ($section->type === \Webkul\Theme\Enums\SectionTypeEnum::CATEGORY_CAROUSEL->value)
            <x-shop::categories.carousel
                :title="$data['title'] ?? ''"
                :src="route('shop.api.categories.index', array_merge((array) ($data['filters'] ?? []), $catalogQuery ?? []))"
                :navigation-link="route('shop.home.index')"
                aria-label="{{ trans('shop::app.home.index.categories-carousel') }}"
            />
        @elseif ($section->type === \Webkul\Theme\Enums\SectionTypeEnum::PRODUCT_CAROUSEL->value)
            <x-shop::products.carousel
                :title="$data['title'] ?? ''"
                :src="route('shop.api.products.index', array_merge((array) ($data['filters'] ?? []), $catalogQuery ?? []))"
                :navigation-link="route('shop.search.index', $data['filters'] ?? [])"
                aria-label="{{ trans('shop::app.home.index.product-carousel') }}"
            />
        @endif

        @if ($marks)
            </div>
        @endif
    @endforeach

    @if ($preview ?? false)
        @include('shop::home.preview-bridge')
    @endif
</x-shop::layouts>
