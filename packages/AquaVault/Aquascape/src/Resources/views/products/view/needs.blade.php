@php
    $place = $needs['plant_position']['rank'] ?? null;
@endphp

<!-- Will It Grow -->
<section class="grid gap-8 rounded-[32px] bg-av-surface-2 p-8 max-lg:rounded-[24px] max-lg:p-5">
    <div>
        <h2 class="aq-title text-[clamp(27px,2.4vw,36px)]">@lang('aquascape::app.tank.question')</h2>

        <p class="mt-4 font-dmserif text-[clamp(21px,1.8vw,26px)] leading-[1.4] text-av-ink">
            @lang('aquascape::app.tank.lead')

            <select
                class="aq-inline-select"
                aria-label="@lang('aquascape::app.tank.light-label')"
                v-model="$tank.light"
                @change="$tank.save()"
            >
                @foreach (trans('aquascape::app.tank.light-options') as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>

            @lang('aquascape::app.tank.light') @lang('aquascape::app.tank.and')

            <select
                class="aq-inline-select"
                aria-label="@lang('aquascape::app.tank.co2-label')"
                v-model="$tank.co2"
                @change="$tank.save()"
            >
                @foreach (trans('aquascape::app.tank.co2-options') as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </p>

        <p
            class="mt-5 flex items-center gap-4 rounded-[20px] px-5 py-4 text-lg font-bold max-lg:text-lg"
            :class="['suits', 'helps'].includes(verdict) ? 'bg-white text-av-brand' : 'bg-[#fbe9e0] text-av-danger'"
            aria-live="polite"
        >
            <span
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-2xl text-white"
                :class="['suits', 'helps'].includes(verdict) ? 'bg-av-primary' : 'bg-av-danger'"
                role="presentation"
            >
                <span :class="['suits', 'helps'].includes(verdict) ? 'aq-tick' : 'icon-cancel'"></span>
            </span>

            @{{ verdicts[verdict] }}
        </p>
    </div>

    <!-- What It Needs -->
    <div class="grid gap-7">
        @foreach (['light_level', 'co2_need'] as $code)
            @isset($needs[$code])
                <div v-pre>
                    <p class="flex items-baseline justify-between text-lg">
                        <span class="text-av-muted">{{ $attributeData->firstWhere('code', $code)['label'] ?? '' }}</span>

                        <span class="font-bold text-av-brand">{{ $needs[$code]['label'] }}</span>
                    </p>

                    <div
                        class="mt-2 grid grid-cols-3 gap-1.5"
                        aria-hidden="true"
                    >
                        @for ($level = 0; $level < 3; $level++)
                            <span
                                @class([
                                    'h-2.5 rounded-full',
                                    'bg-av-primary' => $level <= $needs[$code]['rank'],
                                    'bg-av-line' => $level > $needs[$code]['rank'],
                                ])
                            ></span>
                        @endfor
                    </div>
                </div>
            @endisset
        @endforeach

        @if ($place !== null)
            <div v-pre>
                <p class="flex items-baseline justify-between text-lg">
                    <span class="text-av-muted">@lang('aquascape::app.product.place')</span>

                    <span class="font-bold text-av-brand">{{ $needs['plant_position']['label'] }}</span>
                </p>

                <svg
                    class="mt-2 w-full"
                    viewBox="0 0 360 120"
                    aria-hidden="true"
                >
                    <rect x="2" y="2" width="356" height="116" rx="14" fill="#eaf1ec" stroke="#123b2d" stroke-width="3" />
                    <rect x="16" y="14" width="328" height="12" rx="6" fill="{{ $place === 3 ? '#1c6947' : '#cbdccc' }}" />
                    <rect x="16" y="38" width="100" height="66" rx="10" fill="{{ $place === 2 ? '#1c6947' : '#cbdccc' }}" />
                    <rect x="126" y="60" width="108" height="44" rx="10" fill="{{ $place === 1 ? '#1c6947' : '#cbdccc' }}" />
                    <rect x="244" y="86" width="100" height="18" rx="9" fill="{{ $place === 0 ? '#1c6947' : '#cbdccc' }}" />
                </svg>
            </div>
        @endif
    </div>
</section>
