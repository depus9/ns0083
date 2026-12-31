<x-shop::layouts :has-feature="false">
    <!-- Page Title -->
    <x-slot:title>
        @lang('shop::app.checkout.success.thanks')
    </x-slot>

    <section class="-mt-21 bg-[#dbe9d6] max-lg:-mt-18">
        <div class="mx-auto grid min-h-[min(760px,100svh)] max-w-[1400px] grid-cols-2 items-end gap-12 px-12 pt-32 max-lg:min-h-0 max-lg:grid-cols-1 max-lg:gap-4 max-lg:px-5 max-lg:pt-28">
            <div class="self-center pb-14 max-lg:pb-0">
                <h1 class="font-dmserif text-[clamp(42px,5.4vw,82px)] leading-[1] tracking-[-.018em] text-av-brand">
                    @lang('shop::app.checkout.success.thanks')
                </h1>

                <p class="mt-5 text-xl font-bold text-av-brand">
                    @lang('aquavault::app.account.order-number', ['number' => $order->increment_id])
                </p>

                <p class="mt-2 max-w-110 text-lg leading-relaxed text-av-ink">
                    @if (! empty($order->checkout_message))
                        {!! nl2br(e($order->checkout_message)) !!}
                    @else
                        @lang('shop::app.checkout.success.info')
                    @endif
                </p>

                <ul
                    class="mt-6 max-w-110 divide-y divide-av-brand/20 border-y border-av-brand/20 text-[17px] text-av-ink"
                    v-pre
                >
                    @foreach ($order->items as $item)
                        <li class="flex justify-between gap-6 py-2.5">
                            <span>{{ (int) $item->qty_ordered }} &times; {{ $item->name }}</span>

                            <strong>{{ core()->formatPrice($item->total, $order->order_currency_code) }}</strong>
                        </li>
                    @endforeach

                    <li class="flex justify-between gap-6 py-2.5 font-extrabold text-av-brand">
                        <span>@lang('shop::app.checkout.cart.summary.grand-total')</span>

                        <span>{{ core()->formatPrice($order->grand_total, $order->order_currency_code) }}</span>
                    </li>
                </ul>

                <div class="mt-7 flex flex-wrap items-center gap-x-7 gap-y-3">
                    {{ view_render_event('bagisto.shop.checkout.success.continue-shopping.before', ['order' => $order]) }}

                    <a
                        href="{{ route('shop.search.index') }}"
                        class="aq-button"
                    >
                        @lang('aquascape::app.cart.continue')
                    </a>

                    {{ view_render_event('bagisto.shop.checkout.success.continue-shopping.after', ['order' => $order]) }}

                    @auth('customer')
                        <a
                            href="{{ route('shop.customers.account.orders.view', $order->id) }}"
                            class="aq-link text-[17px]"
                        >
                            @lang('aquavault::app.account.view-order')
                        </a>
                    @endauth
                </div>
            </div>

            <div>
                {{ view_render_event('bagisto.shop.checkout.success.image.before', ['order' => $order]) }}

                <img
                    class="mx-auto h-[min(600px,66vh)] w-auto max-lg:h-80"
                    src="{{ bagisto_asset('images/vessels/amazon-sword.webp') }}"
                    alt=""
                    width="782"
                    height="800"
                >

                {{ view_render_event('bagisto.shop.checkout.success.image.after', ['order' => $order]) }}
            </div>
        </div>
    </section>
</x-shop::layouts>
