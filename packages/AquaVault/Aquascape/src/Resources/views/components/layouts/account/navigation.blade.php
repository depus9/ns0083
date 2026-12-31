@php
    $customer = auth()->guard('customer')->user();

    $isOverview = request()->routeIs('shop.customers.account.index');

    $links = collect(menu()->getItems('customer'))
        ->flatMap(fn ($menuItem) => $menuItem->haveChildren() ? $menuItem->getChildren() : [])
        ->map(fn ($item) => ['name' => $item->getName(), 'url' => $item->getUrl(), 'isCurrent' => ! $isOverview && $item->isActive()])
        ->prepend(['name' => trans('aquavault::app.account.overview'), 'url' => route('shop.customers.account.index'), 'isCurrent' => $isOverview]);
@endphp

<div class="aq-account-nav">
    <div class="flex items-end justify-between gap-6">
        <p
            class="aq-title wrap-anywhere"
            v-pre
        >
            @lang('aquavault::app.account.greeting', ['name' => $customer->first_name])
        </p>

        <x-shop::form
            method="DELETE"
            action="{{ route('shop.customer.session.destroy') }}"
            id="avAccountLogout"
        />

        <button
            type="submit"
            form="avAccountLogout"
            class="aq-link min-h-11 shrink-0 cursor-pointer text-base"
        >
            @lang('shop::app.components.layouts.header.desktop.bottom.logout')
        </button>
    </div>

    <!-- Account Links -->
    <nav
        class="scrollbar-hide mt-6 flex gap-7 overflow-x-auto border-b border-av-line max-lg:-mx-5 max-lg:mt-4 max-lg:gap-5 max-lg:px-5"
        aria-label="@lang('aquavault::app.account.navigation')"
        v-pre
    >
        @foreach ($links as $link)
            <a
                href="{{ $link['url'] }}"
                @class([
                    'shrink-0 whitespace-nowrap border-b-[3px] pb-3 pt-1 text-base font-bold transition-colors',
                    'border-av-accent text-av-brand' => $link['isCurrent'],
                    'border-transparent text-av-muted hover:text-av-brand' => ! $link['isCurrent'],
                ])
                @if ($link['isCurrent'])
                    aria-current="page"
                @endif
            >
                {{ $link['name'] }}
            </a>
        @endforeach
    </nav>
</div>
