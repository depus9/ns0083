<!-- My Tank -->
<div
    class="flex flex-wrap items-center justify-between gap-x-10 gap-y-3 rounded-[28px] bg-av-surface-3 px-7 py-6 max-lg:rounded-[20px] max-lg:px-5 max-lg:py-4"
    v-if="showsTank"
>
    <p class="font-dmserif text-[clamp(23px,2.5vw,34px)] leading-[1.35] text-av-ink">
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

    <label class="flex w-max max-w-full cursor-pointer items-center gap-3 text-base font-bold text-av-brand">
        <input
            type="checkbox"
            class="h-6 w-6 shrink-0 cursor-pointer accent-av-brand"
            v-model="onlySuitable"
            @change="$tank.save()"
        >

        @lang('aquascape::app.tank.only-suitable')
    </label>
</div>
