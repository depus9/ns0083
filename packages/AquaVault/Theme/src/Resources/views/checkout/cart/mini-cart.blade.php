<!-- Mini Cart Vue Component -->
<v-mini-cart>
    <button
        type="button"
        class="flex cursor-pointer items-center gap-2.5 text-av-ink"
        aria-label="@lang('shop::app.checkout.cart.mini-cart.shopping-cart')"
    >
        <span
            class="icon-cart text-[28px] max-lg:text-2xl"
            role="presentation"
        ></span>
    </button>
</v-mini-cart>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-mini-cart-template"
    >
        {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.before') !!}

        @if (core()->getConfigData('sales.checkout.mini_cart.display_mini_cart'))
            <x-shop::drawer ref="drawer">
                <!-- Drawer Toggler -->
                <x-slot:toggle>
                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.toggle.before') !!}

                    <button
                        type="button"
                        class="group flex cursor-pointer items-center gap-2.5 text-av-ink ltr:text-left rtl:text-right"
                        aria-label="@lang('shop::app.checkout.cart.mini-cart.shopping-cart')"
                        @click="getCart"
                    >
                        <span class="relative">
                            <span
                                class="icon-cart text-[28px] transition group-hover:text-av-brand max-lg:text-2xl"
                                role="presentation"
                            ></span>

                            @if (core()->getConfigData('sales.checkout.mini_cart.summary') == 'display_item_quantity')
                                <span
                                    class="absolute -top-2 flex h-5 min-w-5 items-center justify-center rounded-full bg-av-brand px-1.5 text-[11px] font-bold leading-none text-white ltr:left-4 rtl:right-4"
                                    v-if="cart?.items_qty"
                                >
                                    @{{ cart.items_qty }}
                                </span>
                            @else
                                <span
                                    class="absolute -top-2 flex h-5 min-w-5 items-center justify-center rounded-full bg-av-brand px-1.5 text-[11px] font-bold leading-none text-white ltr:left-4 rtl:right-4"
                                    v-if="cart?.items_count"
                                >
                                    @{{ cart.items_count }}
                                </span>
                            @endif
                        </span>

                        <span class="grid leading-tight max-lg:hidden">
                                <span class="text-sm font-semibold group-hover:text-av-brand">
                                    @lang('aquavault::app.header.bottom.cart-title')
                                </span>

                                <span class="text-xs text-av-muted">
                                    @lang('aquavault::app.header.bottom.cart-info')
                                </span>
                            </span>
                    </button>

                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.toggle.after') !!}
                </x-slot>

                <!-- Drawer Header -->
                <x-slot:header>
                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.header.before') !!}

                    <div class="flex items-center justify-between">
                        <p class="text-2xl font-medium max-md:text-xl max-sm:text-xl">
                            @lang('shop::app.checkout.cart.mini-cart.shopping-cart')
                        </p>
                    </div>

                    <p class="text-base max-md:text-zinc-500 max-sm:text-xs">
                        {{ core()->getConfigData('sales.checkout.mini_cart.offer_info')}}
                    </p>

                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.header.after') !!}
                </x-slot>

                <!-- Drawer Content -->
                <x-slot:content>
                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.before') !!}

                    <!-- Free Delivery Progress -->
                    <div
                        class="mt-6 rounded-2xl border border-av-line bg-av-surface-2 p-4 max-md:mt-3"
                        role="status"
                        v-if="freeDeliveryFrom && cart?.items?.length"
                    >
                        <p
                            class="flex items-center gap-2 text-sm font-semibold text-av-ink"
                            v-if="freeDeliveryRemaining > 0"
                        >
                            <span
                                class="icon-truck text-xl text-av-primary"
                                role="presentation"
                            ></span>

                            <span v-text="freeDeliveryAwayText"></span>
                        </p>

                        <p
                            class="flex items-center gap-2 text-sm font-semibold text-av-success"
                            v-else
                        >
                            <span
                                class="icon-truck text-xl"
                                role="presentation"
                            ></span>

                            @lang('aquavault::app.checkout.cart.free-delivery.unlocked')
                        </p>

                        <div
                            class="mt-3 h-2 overflow-hidden rounded-full bg-av-surface-3"
                            aria-hidden="true"
                        >
                            <div
                                class="h-full rounded-full transition-all duration-500"
                                :class="freeDeliveryRemaining > 0 ? 'bg-av-primary' : 'bg-av-success'"
                                :style="{ width: freeDeliveryProgress + '%' }"
                            ></div>
                        </div>
                    </div>

                    <!-- Cart Item Listing -->
                    <div
                        class="mt-9 grid gap-12 max-md:mt-2.5 max-md:gap-5"
                        v-if="cart?.items?.length"
                    >
                        <div
                            class="flex gap-x-5 max-md:gap-x-4"
                            v-for="item in cart?.items"
                        >
                            <!-- Cart Item Image -->
                            {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.image.before') !!}

                            <div class="">
                                <a :href="'{{ route('shop.product_or_category.index', ':slug') }}'.replace(':slug', item.product_url_key)">
                                    <img
                                        :src="item.base_image.small_image_url"
                                        :alt="item.base_image.alt"
                                        class="max-w-28 max-h-28 rounded-xl max-md:max-h-20 max-md:max-w-19"
                                    />
                                </a>
                            </div>

                            {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.image.after') !!}

                            <!-- Cart Item Information -->
                            <div class="grid flex-1 place-content-start justify-stretch gap-y-2.5">
                                <div class="flex justify-between gap-2 max-md:gap-0 max-sm:flex-wrap">

                                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.name.before') !!}

                                    <a
                                        class="max-w-4/5 wrap-anywhere max-md:w-full"
                                        :href="'{{ route('shop.product_or_category.index', ':slug') }}'.replace(':slug', item.product_url_key)"
                                    >
                                        <p class="text-base font-medium max-md:font-normal max-sm:text-sm">
                                            @{{ item.name }}
                                        </p>
                                    </a>

                                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.name.after') !!}

                                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.price.before') !!}

                                    <template v-if="displayTax.prices == 'including_tax'">
                                        <p class="text-lg max-md:font-semibold max-sm:text-sm">
                                            @{{ item.formatted_price_incl_tax }}
                                        </p>
                                    </template>

                                    <template v-else-if="displayTax.prices == 'both'">
                                        <p class="flex flex-col text-lg max-md:font-semibold max-sm:text-sm">
                                            @{{ item.formatted_price_incl_tax }}

                                            <span class="text-xs font-normal text-zinc-500">
                                                @lang('shop::app.checkout.cart.mini-cart.excl-tax')

                                                <span class="font-medium text-black">@{{ item.formatted_price }}</span>
                                            </span>
                                        </p>
                                    </template>

                                    <template v-else>
                                        <p class="text-lg max-md:font-semibold max-sm:text-sm">
                                            @{{ item.formatted_price }}
                                        </p>
                                    </template>

                                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.price.after') !!}
                                </div>

                                <!-- Cart Item Options Container -->
                                <div
                                    class="grid select-none gap-x-2.5 gap-y-1.5 max-sm:gap-y-0.5"
                                    v-if="item.options.length"
                                >

                                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.product_details.before') !!}

                                    <!-- Details Toggler -->
                                    <div class="">
                                        <button
                                            type="button"
                                            class="flex cursor-pointer items-center gap-x-4 text-base max-md:gap-x-1.5 max-md:text-sm max-sm:text-xs text-left ltr:text-left rtl:text-right focus-visible:ring-2 focus-visible:ring-navyBlue focus-visible:outline-hidden rounded-sm"
                                            @click="item.option_show = ! item.option_show"
                                        >
                                            @lang('shop::app.checkout.cart.mini-cart.see-details')

                                            <span
                                                class="text-2xl max-md:text-xl max-sm:text-lg"
                                                :class="{'icon-arrow-up': item.option_show, 'icon-arrow-down': ! item.option_show}"
                                            ></span>
                                        </button>
                                    </div>

                                    <!-- Option Details -->
                                    <div
                                        class="grid gap-2"
                                        v-show="item.option_show"
                                    >
                                        <template v-for="attribute in item.options">
                                            <div class="max-md:grid max-md:gap-0.5">
                                                <p class="text-sm font-medium text-zinc-500 max-md:font-normal max-sm:text-xs">
                                                    @{{ attribute.attribute_name + ':' }}
                                                </p>

                                                <p class="text-sm max-sm:text-xs">
                                                    <template v-if="attribute?.attribute_type === 'file'">
                                                        <a
                                                            :href="attribute.file_url"
                                                            class="text-blue-700"
                                                            target="_blank"
                                                            :download="attribute.file_name"
                                                        >
                                                            @{{ attribute.file_name }}
                                                        </a>
                                                    </template>

                                                    <template v-else>
                                                        @{{ attribute.option_label }}
                                                    </template>
                                                </p>
                                            </div>
                                        </template>
                                    </div>

                                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.product_details.after') !!}
                                </div>

                                <div class="flex flex-wrap items-center gap-5 max-md:gap-2.5">
                                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.quantity_changer.before') !!}

                                    <!-- Cart Item Quantity Changer -->
                                    <x-shop::quantity-changer
                                        v-if="item.can_change_qty"
                                        ::key="'qty-' + item.id + '-' + refreshKey"
                                        class="max-h-9 max-w-37.5 gap-x-2.5 rounded-full px-3.5 py-1.5 max-md:gap-x-2 max-md:px-1 max-md:py-0.5"
                                        name="quantity"
                                        ::value="item?.quantity"
                                        :removable="true"
                                        @change="updateItem($event, item)"
                                        @remove="removeItem(item.id)"
                                    />

                                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.quantity_changer.after') !!}

                                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.remove_button.before') !!}

                                    <!-- Cart Item Remove Button -->
                                    <button
                                        type="button"
                                        class="text-blue-700 max-md:text-sm"
                                        @click="removeItem(item.id)"
                                    >
                                        @lang('shop::app.checkout.cart.mini-cart.remove')
                                    </button>

                                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.remove_button.after') !!}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Empty Cart Section -->
                    <div
                        class="mt-32 pb-8 max-md:mt-32"
                        v-else
                    >
                        <div class="b-0 grid place-items-center gap-y-5 max-md:gap-y-0">
                            <img
                                class="max-md:h-25 max-md:w-25"
                                src="{{ bagisto_asset('images/thank-you.png') }}"
                                loading="lazy"
                                decoding="async"
                            >

                            <p
                                class="text-xl max-md:text-sm"
                                role="heading"
                            >
                                @lang('shop::app.checkout.cart.mini-cart.empty-cart')
                            </p>
                        </div>
                    </div>

                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.after') !!}
                </x-slot>

                <!-- Drawer Footer -->
                <x-slot:footer>
                    <div
                        v-if="cart?.items?.length"
                        class="grid-col-1 grid gap-5 max-md:gap-2.5"
                    >
                        <div
                            class="my-8 flex items-center justify-between border-b border-zinc-200 px-6 pb-2 max-md:my-0 max-md:border-t max-md:px-5 max-md:py-2"
                            :class="{'justify-end!': isLoading}"
                        >
                            {!! view_render_event('bagisto.shop.checkout.mini-cart.subtotal.before') !!}

                            <template v-if="! isLoading">
                                <p class="text-sm font-medium text-zinc-500">
                                    @lang('shop::app.checkout.cart.mini-cart.subtotal')
                                </p>

                                <template v-if="displayTax.subtotal == 'including_tax'">
                                    <p class="text-3xl font-semibold max-md:text-base">
                                        @{{ cart.formatted_sub_total_incl_tax }}
                                    </p>
                                </template>

                                <template v-else-if="displayTax.subtotal == 'both'">
                                    <p class="flex flex-col text-3xl font-semibold max-md:text-sm max-sm:text-right">
                                        @{{ cart.formatted_sub_total_incl_tax }}

                                        <span class="text-sm font-normal text-zinc-500 max-sm:text-xs">
                                            @lang('shop::app.checkout.cart.mini-cart.excl-tax')

                                            <span class="font-medium text-black">@{{ cart.formatted_sub_total }}</span>
                                        </span>
                                    </p>
                                </template>

                                <template v-else>
                                    <p class="text-3xl font-semibold max-md:text-base">
                                        @{{ cart.formatted_sub_total }}
                                    </p>
                                </template>
                            </template>

                            <template v-else>
                                <!-- Spinner -->
                                <svg
                                    class="text-blue h-8 w-8 animate-spin text-[5px] font-semibold max-md:h-7 max-md:w-7 max-sm:h-4 max-sm:w-4"
                                    xmlns="http://www.w3.org/2000/svg"
                                    fill="none"
                                    aria-hidden="true"
                                    viewBox="0 0 24 24"
                                >
                                    <circle
                                        class="opacity-25"
                                        cx="12"
                                        cy="12"
                                        r="10"
                                        stroke="currentColor"
                                        stroke-width="4"
                                    ></circle>

                                    <path
                                        class="opacity-75"
                                        fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                    ></path>
                                </svg>
                            </template>

                            {!! view_render_event('bagisto.shop.checkout.mini-cart.subtotal.after') !!}
                        </div>

                        {!! view_render_event('bagisto.shop.checkout.mini-cart.action.before') !!}

                        <!-- Cart Action Container -->
                        <div class="grid gap-2.5 px-6 max-md:px-4 max-sm:gap-1.5">
                            {!! view_render_event('bagisto.shop.checkout.mini-cart.continue_to_checkout.before') !!}

                            <a
                                href="{{ route('shop.checkout.onepage.index') }}"
                                class="mx-auto block w-full cursor-pointer rounded-full bg-av-action px-11 py-4 text-center text-base font-bold text-white transition hover:bg-av-action-dark max-md:px-5 max-md:py-3"
                            >
                                @lang('shop::app.checkout.cart.mini-cart.continue-to-checkout')
                            </a>

                            {!! view_render_event('bagisto.shop.checkout.mini-cart.continue_to_checkout.after') !!}

                            <div class="block cursor-pointer text-center text-base font-medium max-md:py-1.5">
                                <a href="{{ route('shop.checkout.cart.index') }}">
                                    @lang('shop::app.checkout.cart.mini-cart.view-cart')
                                </a>
                            </div>
                        </div>

                        {!! view_render_event('bagisto.shop.checkout.mini-cart.action.after') !!}
                    </div>
                </x-slot>
            </x-shop::drawer>
        @else
            <a
                href="{{ route('shop.checkout.onepage.index') }}"
                class="group flex items-center gap-2.5 text-av-ink"
                aria-label="@lang('shop::app.checkout.cart.mini-cart.shopping-cart')"
            >
                {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.toggle.before') !!}

                <span class="relative">
                    <span
                        class="icon-cart text-[28px] transition group-hover:text-av-brand max-lg:text-2xl"
                        aria-hidden="true"
                    ></span>

                    <span
                        class="absolute -top-2 flex h-5 min-w-5 items-center justify-center rounded-full bg-av-brand px-1.5 text-[11px] font-bold leading-none text-white ltr:left-4 rtl:right-4"
                        v-if="cart?.items_qty"
                    >
                        @{{ cart.items_qty }}
                    </span>
                </span>

                <span class="grid leading-tight max-lg:hidden">
                            <span class="text-sm font-semibold group-hover:text-av-brand">
                                @lang('aquavault::app.header.bottom.cart-title')
                            </span>

                            <span class="text-xs text-av-muted">
                                @lang('aquavault::app.header.bottom.cart-info')
                            </span>
                        </span>

                {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.toggle.after') !!}
            </a>
        @endif

        {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.after') !!}
    </script>

    @php
        $hasCartItems = (bool) \Webkul\Checkout\Facades\Cart::getCart()?->items->isNotEmpty();

        $freeDeliveryThreshold = \AquaVault\Theme\Carriers\FreeAboveThreshold::threshold();

        $freeDeliveryFrom = $freeDeliveryThreshold && core()->getConfigData('sales.carriers.free.active')
            ? core()->convertPrice($freeDeliveryThreshold)
            : null;

        $willResponseBeCached = \Webkul\FPC\FullPageCache::willCache();
    @endphp

    <script type="module">
        app.component("v-mini-cart", {
            template: '#v-mini-cart-template',

            data() {
                @if ($willResponseBeCached)
                    let miniCart = '<bagisto-response-cache-mini-cart>';
                @else
                    let miniCart = {!! $hasCartItems ? 'null' : json_encode(['items_qty' => 0, 'items' => []]) !!};
                @endif

                return  {
                    refreshKey: 0,

                    cart: miniCart,

                    isLoading:false,

                    freeDeliveryFrom: @json($freeDeliveryFrom),

                    freeDeliveryAwayTemplate: @json(trans('aquavault::app.checkout.cart.free-delivery.away')),

                    opensOnAdd: @json(! request()->routeIs('shop.checkout.*')),

                    displayTax: {
                        prices: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_prices') }}",
                        subtotal: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_subtotal') }}",
                    },
                };
            },

            computed: {
                /**
                 * How much more the cart needs before free delivery is offered.
                 */
                freeDeliveryRemaining() {
                    return Math.max(0, this.freeDeliveryFrom - Number(this.cart?.sub_total ?? 0));
                },

                /**
                 * How far the cart is towards free delivery, as a percentage.
                 */
                freeDeliveryProgress() {
                    return Math.min(100, Math.round(Number(this.cart?.sub_total ?? 0) / this.freeDeliveryFrom * 100));
                },

                /**
                 * The "you're A$X away" line, with the remaining amount in the shopper's currency.
                 */
                freeDeliveryAwayText() {
                    return this.freeDeliveryAwayTemplate.replace(':amount', this.$shop.formatPrice(this.freeDeliveryRemaining));
                },
            },

            watch: {
                cart() {
                    this.shareCart();
                },
            },

            mounted() {
                if (typeof this.cart === 'string') {
                    this.cart = null;
                }

                if (! this.cart) {
                    this.getCart();
                }

                this.$emitter.on('update-mini-cart', (cart) => {
                    const previousQty = this.cart?.items_qty ?? 0;

                    this.cart = cart;

                    if (
                        this.opensOnAdd
                        && (cart?.items_qty ?? 0) > previousQty
                    ) {
                        this.$refs.drawer?.open();
                    }
                });

                this.$emitter.on('aquavault:cart-request', this.shareCart);

                this.shareCart();
            },

            methods: {
                /**
                 * Tell the compact header the cart's item count and total, once the cart is known.
                 */
                shareCart() {
                    if (! this.cart) {
                        return;
                    }

                    this.$emitter.emit('aquavault:cart', {
                        qty: this.cart.items_qty ?? 0,
                        total: this.cart.formatted_sub_total ?? '',
                    });
                },

                /**
                 * Fetch the current cart into the drawer.
                 */
                getCart() {
                    this.$axios.get('{{ route('shop.api.checkout.cart.index') }}')
                        .then(response => {
                            this.cart = response.data.data;
                        })
                        .catch(error => {});
                },

                /**
                 * Change an item's quantity, warning when the cart refuses it.
                 */
                updateItem(quantity, item) {
                    this.isLoading = true;

                    let qty = {};

                    qty[item.id] = quantity;

                    this.$axios.put('{{ route('shop.api.checkout.cart.update') }}', { qty })
                        .then(response => {
                            this.isLoading = false;

                            const payload = response.data.data;

                            if (payload && payload.items !== undefined) {
                                this.cart = payload;
                            } else {
                                this.$emitter.emit('add-flash', {
                                    type: 'warning',
                                    message: payload?.message || response.data.message,
                                });
                            }

                            this.refreshKey++;
                        })
                        .catch(error => {
                            this.isLoading = false;

                            this.$emitter.emit('add-flash', {
                                type: 'error',
                                message: error.response?.data?.message || error.message,
                            });

                            this.refreshKey++;
                        });
                },

                /**
                 * Remove an item from the cart once the customer confirms.
                 */
                removeItem(itemId) {
                    this.$emitter.emit('open-confirm-modal', {
                        agree: () => {
                            this.isLoading = true;

                            this.$axios.post('{{ route('shop.api.checkout.cart.destroy') }}', {
                                '_method': 'DELETE',
                                'cart_item_id': itemId,
                            })
                            .then(response => {
                                this.cart = response.data.data;

                                this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                                this.isLoading = false;
                            })
                            .catch(error => {
                                this.$emitter.emit('add-flash', { type: 'error', message: response.data.message });

                                this.isLoading = false;
                            });
                        }
                    });
                },
            },
        });
    </script>
@endpushOnce
