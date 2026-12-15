@props(['placement' => 'footer'])

{!! view_render_event('bagisto.shop.layout.features.before') !!}

@inject('sectionRepository', \Webkul\Theme\Repositories\SectionRepository::class)

@php
    $channel = core()->getCurrentChannel();

    $sections = $sectionRepository->findAllOfType(
        \Webkul\Theme\Enums\SectionTypeEnum::SERVICES_CONTENT->value,
        $channel->id,
        $channel->theme,
        app()->getLocale()
    );
@endphp

<!-- Features -->
@foreach ($sections as $section)
    @continue (empty($section->options['services']))

    <div
        class="av-rings container {{ $placement === 'hero' ? 'mt-8 max-md:mt-6' : 'mt-16 max-md:mt-10' }}"
        v-pre
        @if ($sectionRepository->isPreviewing())
            data-section-id="{{ $section->id }}"
            data-section-name="{{ $section->name }}"
        @endif
    >
        <div class="av-glow-cycle grid grid-cols-4 gap-4 max-lg:grid-cols-2 max-sm:gap-2.5">
            @foreach ($section->options['services'] as $service)
                <div class="av-glow flex items-center gap-4 rounded-[18px] border border-av-line px-6 py-5 max-md:px-4 max-md:py-4 max-sm:flex-col max-sm:items-start max-sm:gap-2.5">
                    <span
                        class="{{ $service['service_icon'] }} av-icon-tile h-11 w-11 text-2xl"
                        role="presentation"
                    >
                    </span>

                    <div class="min-w-0">
                        <!-- Service Title -->
                        <p class="text-sm font-bold text-av-ink">
                            {{ $service['title'] }}
                        </p>

                        <!-- Service Description -->
                        <p class="mt-0.5 text-xs font-medium text-av-muted">
                            {{ $service['description'] }}
                        </p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endforeach

{!! view_render_event('bagisto.shop.layout.features.after') !!}