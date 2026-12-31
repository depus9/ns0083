<!-- Breadcrumb -->
<nav
    class="col-span-full text-[15px] font-semibold text-av-brand"
    aria-label="@lang('aquavault::app.listing.breadcrumb')"
    v-pre
>
    @foreach ($crumbs as $crumb)
        @if ($crumb['url'])
            <a
                href="{{ $crumb['url'] }}"
                class="underline-offset-4 hover:underline"
            >
                {{ $crumb['title'] }}
            </a>

            @if (! $loop->remaining || $loop->remaining > 1)
                <span
                    class="mx-1.5 opacity-60"
                    aria-hidden="true"
                >/</span>
            @endif
        @endif
    @endforeach
</nav>
