@php
    $customer = auth()->guard('customer')->user();

    $overview = new \AquaVault\Theme\Support\AccountOverview($customer);

    $recentOrders = $overview->recentOrders();

    $primaryAddress = $overview->primaryAddress();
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

    <x-shop::layouts.account.navigation />

    <div class="av-account-overview min-w-0">
        <h1 class="sr-only">@lang('aquavault::app.account.overview')</h1>

        <div class="grid grid-cols-[minmax(0,1fr)_340px] items-start gap-16 max-xl:gap-10 max-lg:grid-cols-1">
            <!-- Recent Orders -->
            <section
                class="aq-panel"
                aria-labelledby="av-recent-orders"
            >
                <div class="flex items-center justify-between gap-4">
                    <h2
                        id="av-recent-orders"
                        class="font-dmserif text-[30px] leading-tight text-av-brand"
                    >
                        @lang('aquavault::app.account.recent-orders')
                    </h2>

                    @if ($recentOrders->isNotEmpty())
                        <a
                            href="{{ route('shop.customers.account.orders.index') }}"
                            class="aq-link text-base"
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
                                        {{ core()->formatDate($order->created_at, 'd M Y') }},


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
                                    class="aq-chip border-av-brand shrink-0 font-bold!"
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
                    <div class="mt-4 rounded-[28px] bg-av-surface-3 px-8 py-10">
                        <p class="text-xl font-bold text-av-brand">
                            @lang('aquavault::app.account.no-orders')
                        </p>

                        <p class="mt-1 text-base text-av-muted">
                            @lang('aquavault::app.account.no-orders-text')
                        </p>

                        <a
                            href="{{ route('shop.search.index') }}"
                            class="aq-button mt-6"
                        >
                            @lang('aquavault::app.account.start-shopping')
                        </a>
                    </div>
                @endif
            </section>

            <div class="grid gap-9">
                <!-- Delivery Address -->
                <section
                    class="aq-panel"
                    aria-labelledby="av-primary-address"
                >
                    <div class="flex items-center justify-between gap-4">
                        <h2
                            id="av-primary-address"
                            class="font-dmserif text-[30px] leading-tight text-av-brand"
                        >
                            @lang('aquavault::app.account.delivery-address')
                        </h2>

                        @if ($primaryAddress)
                            <a
                                href="{{ route('shop.customers.account.addresses.edit', $primaryAddress->id) }}"
                                class="aq-link text-base"
                            >
                                @lang('aquavault::app.account.edit')
                            </a>
                        @endif
                    </div>

                    @if ($primaryAddress)
                        <address
                            class="mt-3 text-[17px] not-italic leading-7 text-av-muted"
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
                        <p class="mt-3 text-[17px] text-av-muted">
                            @lang('aquavault::app.account.no-address')
                        </p>

                        <a
                            href="{{ route('shop.customers.account.addresses.create') }}"
                            class="mt-3 inline-flex aq-link text-base"
                        >
                            @lang('shop::app.customers.account.addresses.index.add-address')
                        </a>
                    @endif
                </section>

                <!-- Account Details -->
                <section
                    class="aq-panel"
                    aria-labelledby="av-account-details"
                >
                    <div class="flex items-center justify-between gap-4">
                        <h2
                            id="av-account-details"
                            class="font-dmserif text-[30px] leading-tight text-av-brand"
                        >
                            @lang('aquavault::app.account.details')
                        </h2>

                        <a
                            href="{{ route('shop.customers.account.profile.edit') }}"
                            class="aq-link text-base"
                        >
                            @lang('aquavault::app.account.edit')
                        </a>
                    </div>

                    <dl
                        class="mt-3 grid gap-1.5 text-[17px]"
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
