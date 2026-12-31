<div class="mx-auto max-w-[1400px] px-12 pb-7 pt-9 max-lg:px-5 max-lg:pb-4 max-lg:pt-4">
    <!-- Breadcrumb -->
    <nav aria-label="@lang('aquavault::app.listing.breadcrumb')">
        <ol
            class="flex flex-wrap items-center gap-x-2.5 text-[15px] text-av-muted"
            v-pre
        >
            @foreach ($crumbs as $crumb)
                <li
                    class="flex items-center gap-x-2.5"
                    @if ($loop->last)
                        aria-current="page"
                    @endif
                >
                    @if ($crumb['url'])
                        <a
                            href="{{ $crumb['url'] }}"
                            class="underline-offset-4 hover:text-av-brand hover:underline"
                        >
                            {{ $crumb['title'] }}
                        </a>

                        <span aria-hidden="true">/</span>
                    @else
                        {{ $crumb['title'] }}
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>

    <h1
        class="aq-title mt-2 wrap-anywhere text-[clamp(38px,5vw,68px)]"
        v-pre
    >
        {{ $title }}
    </h1>
</div>
