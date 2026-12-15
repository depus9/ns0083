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
        class="container {{ $placement === 'hero' ? 'mt-8 max-md:mt-6' : 'mt-16 max-md:mt-10' }}"
        v-pre
        @if ($sectionRepository->isPreviewing())
            data-section-id="{{ $section->id }}"
            data-section-name="{{ $section->name }}"
        @endif
    >
        <div class="grid grid-cols-4 gap-px overflow-hidden rounded-[20px] border border-av-line bg-av-line max-lg:grid-cols-2">
            @foreach ($section->options['services'] as $service)
                <div class="flex items-center gap-4 bg-white px-6 py-5 max-md:px-4 max-md:py-4 max-sm:flex-col max-sm:items-start max-sm:gap-2.5">
                    <span
                        class="{{ $service['service_icon'] }} flex h-11 w-11 shrink-0 items-center justify-center rounded-[14px] bg-av-primary-soft text-2xl text-av-primary"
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