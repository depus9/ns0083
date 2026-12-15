<div class="container pt-6 max-md:pt-4">
    <!-- Breadcrumb -->
    <nav aria-label="@lang('aquavault::app.listing.breadcrumb')">
        <ol
            class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-av-muted"
            v-pre
        >
            @foreach ($crumbs as $crumb)
                @if (! $loop->last)
                    <li class="flex items-center gap-x-2">
                        <a
                            href="{{ $crumb['url'] }}"
                            class="transition hover:text-av-primary"
                        >
                            {{ $crumb['title'] }}
                        </a>

                        <span
                            class="icon-arrow-right text-base rtl:icon-arrow-left"
                            role="presentation"
                        ></span>
                    </li>
                @else
                    <li
                        class="font-medium text-av-ink"
                        aria-current="page"
                    >
                        {{ $crumb['title'] }}
                    </li>
                @endif
            @endforeach
        </ol>
    </nav>

    <!-- Title -->
    <h1
        class="mt-3 break-words text-[32px] font-extrabold leading-tight tracking-tight text-av-ink max-md:text-2xl"
        v-pre
    >
        {{ $title }}
    </h1>
</div>
