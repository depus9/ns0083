@php
    $customer = auth()->guard('customer')->user();

    $overview = new \AquaVault\Theme\Support\AccountOverview($customer);

    $recentOrders = $overview->recentOrders();

    $primaryAddress = $overview->primaryAddress();

    $stats = [
        [
            'label' => trans('aquavault::app.account.stats.orders'),
            'count' => $overview->orderCount(),
            'icon' => 'icon-orders',
            'url' => route('shop.customers.account.orders.index'),
        ],
        [
            'label' => trans('aquavault::app.account.stats.wishlist'),
            'count' => $overview->wishlistCount(),
            'icon' => 'icon-heart',
            'url' => route('shop.customers.account.wishlist.index'),
        ],
        [
            'label' => trans('aquavault::app.account.stats.addresses'),
            'count' => $overview->addressCount(),
            'icon' => 'icon-location',
            'url' => route('shop.customers.account.addresses.index'),
        ],
    ];
@endphp

<x-shop::layouts.account>
    <!-- Page Title -->
    <x-slot:title>
        @lang('shop::app.layouts.my-account')
    </x-slot>

    <!-- Breadcrumbs -->
    @if ((core()->getConfigData('general.general.breadcrumbs.shop')))
        @section('breadcrumbs')
            <x-shop::breadcrumbs name="account" />
        @endSection
    @endif

    <x-shop::layouts.account.navigation class="max-md:order-2" />

    <div class="av-account-overview min-w-0 flex-auto max-md:order-1">
        <!-- Heading -->
        <div>
            <h1 class="text-[28px] font-extrabold leading-tight tracking-tight text-av-ink max-md:text-2xl">
                @lang('aquavault::app.account.overview')
            </h1>

            <p class="mt-1 text-av-muted">
                @lang('aquavault::app.account.intro')
            </p>
        </div>

        <!-- Stats -->
        <ul class="mt-6 grid grid-cols-3 gap-4 max-sm:gap-2.5">
            @foreach ($stats as $stat)
                <li>
                    <a
                        href="{{ $stat['url'] }}"
                        class="group flex h-full items-center gap-4 rounded-[20px] border border-av-line bg-white p-5 transition hover:border-av-primary/40 hover:shadow-[0_10px_24px_-16px_rgb(11_53_201/.5)] max-sm:flex-col max-sm:items-start max-sm:gap-2 max-sm:p-3.5"
                    >
                        <span
                            class="{{ $stat['icon'] }} flex h-12 w-12 shrink-0 items-center justify-center rounded-[14px] bg-av-primary-soft text-2xl text-av-primary max-sm:h-10 max-sm:w-10 max-sm:text-xl"
                            role="presentation"
                        ></span>

                        <span class="min-w-0">
                            <span class="block text-2xl font-extrabold leading-none text-av-ink max-sm:text-xl">
                                {{ $stat['count'] }}
                            </span>

                            <span class="mt-1 block text-sm font-medium text-av-muted group-hover:text-av-primary max-sm:text-xs">
                                {{ $stat['label'] }}
                            </span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="mt-6 grid grid-cols-[minmax(0,1fr)_320px] items-start gap-6 max-xl:grid-cols-1">
            <!-- Recent Orders -->
            <section
                class="av-account-card"
                aria-labelledby="av-recent-orders"
            >
                <div class="flex items-center justify-between gap-4">
                    <h2
                        id="av-recent-orders"
                        class="text-lg font-extrabold text-av-ink"
                    >
                        @lang('aquavault::app.account.recent-orders')
                    </h2>

                    @if ($recentOrders->isNotEmpty())
                        <a
                            href="{{ route('shop.customers.account.orders.index') }}"
                            class="text-sm font-bold text-av-primary hover:underline"
                        >
                            @lang('aquavault::app.account.view-all-orders')
                        </a>
                    @endif
                </div>

                @if ($recentOrders->isNotEmpty())
                    <ul class="mt-4 divide-y divide-av-line">
                        @foreach ($recentOrders as $order)
                            @php
                                $status = \AquaVault\Theme\Support\AccountOverview::statusLabel($order->status);
                            @endphp

                            <li class="flex items-center gap-4 py-4 first:pt-0 last:pb-0 max-sm:flex-wrap max-sm:gap-y-2">
                                <div class="min-w-0 flex-auto">
                                    <p class="font-bold text-av-ink">
                                        @lang('aquavault::app.account.order-number', ['number' => $order->increment_id])
                                    </p>

                                    <p class="mt-0.5 text-sm text-av-muted">
                                        {{ core()->formatDate($order->created_at, 'd M Y') }}

                                        &middot;

                                        {{ trans_choice('aquavault::app.account.item-count', (int) $order->total_qty_ordered, ['count' => (int) $order->total_qty_ordered]) }}
                                    </p>
                                </div>

                                <p class="{{ $status['class'] }} shrink-0">
                                    {{ $status['label'] }}
                                </p>

                                <p class="w-24 shrink-0 text-right font-bold text-av-ink max-sm:w-auto max-sm:flex-auto max-sm:text-left">
                                    {{ core()->formatPrice($order->grand_total, $order->order_currency_code) }}
                                </p>

                                <a
                                    href="{{ route('shop.customers.account.orders.view', $order->id) }}"
                                    class="shrink-0 rounded-[10px] border border-av-line px-3.5 py-2 text-sm font-bold text-av-ink transition hover:border-av-primary hover:text-av-primary"
                                >
                                    @lang('aquavault::app.account.view-order')

                                    <span class="sr-only">
                                        @lang('aquavault::app.account.order-number', ['number' => $order->increment_id])
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="mt-4 rounded-2xl bg-av-surface-2 px-6 py-8 text-center">
                        <span
                            class="icon-orders text-4xl text-av-muted"
                            role="presentation"
                        ></span>

                        <p class="mt-2 font-bold text-av-ink">
                            @lang('aquavault::app.account.no-orders')
                        </p>

                        <p class="mt-1 text-sm text-av-muted">
                            @lang('aquavault::app.account.no-orders-text')
                        </p>

                        <a
                            href="{{ route('shop.search.index') }}"
                            class="mt-4 inline-flex rounded-full bg-av-primary px-5 py-2.5 text-sm font-bold text-white transition hover:bg-av-primary-dark"
                        >
                            @lang('aquavault::app.account.start-shopping')
                        </a>
                    </div>
                @endif
            </section>

            <div class="grid gap-6">
                <!-- Delivery Address -->
                <section
                    class="av-account-card"
                    aria-labelledby="av-primary-address"
                >
                    <div class="flex items-center justify-between gap-4">
                        <h2
                            id="av-primary-address"
                            class="text-lg font-extrabold text-av-ink"
                        >
                            @lang('aquavault::app.account.delivery-address')
                        </h2>

                        @if ($primaryAddress)
                            <a
                                href="{{ route('shop.customers.account.addresses.edit', $primaryAddress->id) }}"
                                class="text-sm font-bold text-av-primary hover:underline"
                            >
                                @lang('aquavault::app.account.edit')
                            </a>
                        @endif
                    </div>

                    @if ($primaryAddress)
                        <address
                            class="mt-3 text-sm not-italic leading-6 text-av-muted"
                            v-pre
                        >
                            <span class="block font-bold text-av-ink">
                                {{ $primaryAddress->first_name }} {{ $primaryAddress->last_name }}
                            </span>

                            {{ $primaryAddress->address }}<br>

                            {{ $primaryAddress->city }} {{ $primaryAddress->state }} {{ $primaryAddress->postcode }}<br>

                            {{ $primaryAddress->phone }}
                        </address>
                    @else
                        <p class="mt-3 text-sm text-av-muted">
                            @lang('aquavault::app.account.no-address')
                        </p>

                        <a
                            href="{{ route('shop.customers.account.addresses.create') }}"
                            class="mt-3 inline-flex text-sm font-bold text-av-primary hover:underline"
                        >
                            @lang('shop::app.customers.account.addresses.index.add-address')
                        </a>
                    @endif
                </section>

                <!-- Account Details -->
                <section
                    class="av-account-card"
                    aria-labelledby="av-account-details"
                >
                    <div class="flex items-center justify-between gap-4">
                        <h2
                            id="av-account-details"
                            class="text-lg font-extrabold text-av-ink"
                        >
                            @lang('aquavault::app.account.details')
                        </h2>

                        <a
                            href="{{ route('shop.customers.account.profile.edit') }}"
                            class="text-sm font-bold text-av-primary hover:underline"
                        >
                            @lang('aquavault::app.account.edit')
                        </a>
                    </div>

                    <dl
                        class="mt-3 grid gap-2 text-sm"
                        v-pre
                    >
                        <div>
                            <dt class="sr-only">@lang('aquavault::app.account.name')</dt>

                            <dd class="font-bold text-av-ink">
                                {{ $customer->name }}
                            </dd>
                        </div>

                        <div>
                            <dt class="sr-only">@lang('aquavault::app.account.email')</dt>

                            <dd class="break-all text-av-muted">
                                {{ $customer->email }}
                            </dd>
                        </div>

                        @if ($customer->phone)
                            <div>
                                <dt class="sr-only">@lang('aquavault::app.account.phone')</dt>

                                <dd class="text-av-muted">
                                    {{ $customer->phone }}
                                </dd>
                            </div>
                        @endif
                    </dl>
                </section>
            </div>
        </div>
    </div>
</x-shop::layouts.account>
