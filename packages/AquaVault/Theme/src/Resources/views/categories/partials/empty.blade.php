<div class="grid w-full justify-items-center rounded-2xl border border-av-line bg-white px-6 py-20 text-center max-md:py-14">
    <span class="flex h-20 w-20 items-center justify-center rounded-full bg-av-primary-soft text-av-primary">
        <span
            class="icon-search text-4xl"
            role="presentation"
        ></span>
    </span>

    <p
        class="mt-6 text-xl font-bold text-av-ink"
        role="heading"
        aria-level="2"
    >
        @lang('aquavault::app.listing.empty.title')
    </p>

    <p class="mt-2 max-w-md text-sm text-av-muted">
        @lang('aquavault::app.listing.empty.text')
    </p>

    <div class="mt-6 flex flex-wrap justify-center gap-3">
        <button
            type="button"
            class="inline-flex h-11 cursor-pointer items-center rounded-[10px] bg-av-primary px-6 text-sm font-semibold text-white transition hover:bg-av-primary-dark"
            v-if="hasAppliedFilters"
            @click="resetFilters"
        >
            @lang('aquavault::app.listing.empty.reset')
        </button>

        @if ($showsBrowseAll)
            <a
                href="{{ route('shop.search.index') }}"
                class="inline-flex h-11 items-center rounded-[10px] border border-av-line bg-white px-6 text-sm font-semibold text-av-ink transition hover:border-av-primary hover:text-av-primary"
                v-else
            >
                @lang('aquavault::app.listing.empty.browse')
            </a>
        @endif
    </div>
</div>
