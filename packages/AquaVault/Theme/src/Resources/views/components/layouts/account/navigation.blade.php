@php
    $customer = auth()->guard('customer')->user();

    $initials = mb_strtoupper(mb_substr($customer->first_name, 0, 1).mb_substr($customer->last_name ?? '', 0, 1));

    $isOverview = request()->routeIs('shop.customers.account.index');
@endphp

<aside
    {{ $attributes->merge(['class' => 'av-account-nav w-75 shrink-0 max-xl:w-67.5 max-md:w-full']) }}
    aria-label="@lang('aquavault::app.account.navigation')"
>
    <!-- Customer Card -->
    <div @class([
        'av-hero-water flex items-center gap-4 rounded-[20px] bg-av-brand p-5 text-white',
        'max-md:hidden' => $isOverview,
    ])>
        @if ($customer->image_url)
            <img
                src="{{ $customer->image_url }}"
                class="h-14 w-14 shrink-0 rounded-full object-cover ring-2 ring-white/40"
                alt="{{ trans('shop::app.components.layouts.account.profile-image') }}"
            >
        @else
            <span
                class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-white text-lg font-extrabold text-av-brand"
                aria-hidden="true"
                v-pre
            >
                {{ $initials }}
            </span>
        @endif

        <div
            class="min-w-0"
            v-pre
        >
            <p class="truncate text-lg font-extrabold leading-tight">
                @lang('aquavault::app.account.greeting', ['name' => $customer->first_name])
            </p>

            <p class="truncate text-sm text-white/75">
                {{ $customer->email }}
            </p>
        </div>
    </div>

    <!-- Account Links -->
    <nav @class([
        'mt-4 overflow-hidden rounded-[20px] border border-av-line bg-white p-2',
        'max-md:mt-0' => $isOverview,
    ])>
        <ul class="grid gap-0.5">
            <li>
                <a
                    href="{{ route('shop.customers.account.index') }}"
                    @class(['av-account-link', 'is-active' => $isOverview])
                    @if ($isOverview) aria-current="page" @endif
                >
                    <span
                        class="av-account-link-icon icon-grid-view"
                        role="presentation"
                    ></span>

                    @lang('aquavault::app.account.overview')
                </a>
            </li>

            @foreach (menu()->getItems('customer') as $menuItem)
                @foreach ($menuItem->haveChildren() ? $menuItem->getChildren() : [] as $subMenuItem)
                    @php
                        $isCurrent = ! $isOverview && $subMenuItem->isActive();
                    @endphp

                    <li>
                        <a
                            href="{{ $subMenuItem->getUrl() }}"
                            @class(['av-account-link', 'is-active' => $isCurrent])
                            @if ($isCurrent) aria-current="page" @endif
                        >
                            <span
                                class="av-account-link-icon {{ $subMenuItem->getIcon() }}"
                                role="presentation"
                            ></span>

                            {{ $subMenuItem->getName() }}
                        </a>
                    </li>
                @endforeach
            @endforeach
        </ul>

        <!-- Sign Out -->
        <div class="av-grad-border mt-2 border-t border-av-line pt-2">
            <x-shop::form
                method="DELETE"
                action="{{ route('shop.customer.session.destroy') }}"
                id="avAccountLogout"
            />

            <button
                type="submit"
                form="avAccountLogout"
                class="av-account-link w-full text-av-accent hover:bg-av-accent/5 hover:text-av-accent"
            >
                <span
                    class="av-account-link-icon icon-arrow-left bg-av-accent/10 text-av-accent rtl:icon-arrow-right"
                    role="presentation"
                ></span>

                @lang('shop::app.components.layouts.header.desktop.bottom.logout')
            </button>
        </div>
    </nav>
</aside>
